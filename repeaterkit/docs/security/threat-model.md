# RepeaterKit — Security Threat Model & Verification Report

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  
**Date:** October 2026 (Audited & Verified: Stage E)  
**Status:** **PASSED & VERIFIED (Stage E Hands-on Security Verification Complete)**  

---

## 1. Overview & Assets

RepeaterKit adds repeatable custom field capability to WordPress sites running ACF Free or Secure Custom Fields. The primary security objective is to ensure that user-supplied structured row data cannot be exploited to compromise data integrity, execute arbitrary code, escalate privileges, or conduct client-side attacks.

### Primary Assets
1. **Database Postmeta Records:** Stored repeater values in `wp_postmeta`.
2. **Media Attachments:** Uploaded media and file metadata.
3. **Editor Session & UI:** Browser context of authenticated WordPress administrators and authors.
4. **Site Availability:** Server memory and CPU limits against denial-of-service payloads.

---

## 2. Threat Analysis & Verification Matrix

| Threat ID | Threat Category | Implemented Mitigation in Code | Verification Status | Evidence File & Real Results |
|---|---|---|---|---|
| **THREAT-01** | **Stored XSS** | Type sanitization (`sanitize_text_field`, `wp_kses_post`, `esc_url_raw`). Contextual escaping in `rpk_the_sub_field()` (`esc_html`, `esc_attr`, `esc_url`). | **VERIFIED** | [`phpunit-security.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/phpunit-security.txt): `<script>` and `javascript:` payloads stripped from text/url subfields; HTML attributes escaped. |
| **THREAT-02** | **CSRF** | AJAX endpoints verify `check_ajax_referer('rpk_ajax_nonce', 'nonce')`. Form submissions inherit ACF nonces. | **VERIFIED** | [`http-endpoints.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/http-endpoints.txt): Requests with missing, invalid, or wrong-action nonces rejected with HTTP 403 / `-1`. |
| **THREAT-03** | **IDOR on Attachments** | `Subfields::sanitize_attachment_id()` checks post existence, `post_type === 'attachment'`, parent post status, and user read capabilities. | **VERIFIED** | [`phpunit-security.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/phpunit-security.txt): Non-existent IDs, non-attachment IDs, and attachments on another user's private draft rejected (returns 0). |
| **THREAT-04** | **Privilege Escalation via Import** | `Export::handle_import_rows()` and `handle_export_rows()` check `current_user_can('edit_post', $post_id)`. | **VERIFIED** | [`http-endpoints.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/http-endpoints.txt) & [`phpunit-security.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/phpunit-security.txt): Logged-out and subscriber rejected (403); author blocked on other users' posts. |
| **THREAT-05** | **DoS via Oversized Payload** | `Export::handle_import_rows()` enforces `MAX_PAYLOAD_BYTES = 512000` (500 KB limit). | **VERIFIED** | [`http-endpoints.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/http-endpoints.txt): 520 KB payload rejected immediately with HTTP 413 `Payload exceeds 500 KB limit.`. |
| **THREAT-06** | **Arbitrary Code Execution / Unserialize** | No `eval()`, `extract()`, or dynamic includes. `unserialize()` strictly configured with `['allowed_classes' => false]`. | **VERIFIED** | [`static-analysis.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/static-analysis.txt): Static grep audit shows zero dangerous functions across all 13 PHP files. |
| **THREAT-07** | **Data Truncation via `max_input_vars`** | `Storage::save_rows()` supports single-JSON submission mode (`_rpk_json`) and server-side threshold warnings. | **VERIFIED** | [`max-input-vars.txt`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/max-input-vars.txt): 200 rows x 6 subfields saved with 100% data integrity (0 rows lost) via single-JSON mode. |

---

## 3. Discoveries & Hardening Implemented in Stage E

1. **Attachment IDOR Hardening on Private Parents:**
   - *Discovery:* Standard attachment checks previously only checked `post_type === 'attachment'`. If an attachment was attached to an administrator's private or draft post, an unauthorized author could guess the attachment ID.
   - *Fix:* Added parent post status and `current_user_can('read_post', $parent_id)` validation in [`Subfields::sanitize_attachment_id()`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/includes/class-rpk-subfields.php#L190-L225).
2. **Strict Schema Conformity on Tampered Saves:**
   - *Discovery:* Unreferenced keys injected into form submissions or JSON payloads were previously preserved if scalar.
   - *Fix:* Hardened [`Storage::save_rows()`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/includes/class-rpk-storage.php#L110-L155) to only store recognized subfields and sanitized row IDs, completely dropping injected arbitrary keys.
3. **Choice and Range Enforcement:**
   - *Discovery:* Select, radio, checkbox, and number subfields were accepting arbitrary string inputs.
   - *Fix:* Added choice whitelist validation for select/radio/checkbox and numeric boundary clamping (`min`/`max`) for number/range subfields.
4. **Single-JSON Submission Mode (`_rpk_json`):**
   - *Discovery:* 200 rows with 6 subfields creates 1,400 input variables, exceeding default PHP `max_input_vars` (1000) and causing PHP to silently drop 58 rows.
   - *Fix:* Implemented single-JSON submission support in [`Storage::save_rows()`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/includes/class-rpk-storage.php#L90-L105), compressing 1,400 variables into 1 payload variable with 100% data retention.

---

## 4. Residual Risks & Developer Requirements

1. **Raw Value Escaping in Templates:**
   - When developers use `rpk_get_sub_field()`, the raw formatted value is returned. The developer **must** escape the value appropriately for the HTML context (`esc_html`, `esc_attr`, `esc_url`).
   - Mitigation: Clearly documented in the docblock and developer guide; `rpk_the_sub_field()` provided as the recommended auto-escaping alternative.
2. **Third-Party ACF Filter Tampering:**
   - Filters like `repeaterkit/save_rows` or `repeaterkit/format_subfield_value` allow custom themes/plugins to alter values. If a third-party hook un-escapes content, it is outside the plugin's boundary.
