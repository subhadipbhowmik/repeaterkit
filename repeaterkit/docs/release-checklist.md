# RepeaterKit — WordPress.org Release Checklist

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  
**Target Release Date:** October 2026  

---

## 1. Trademark & Naming Compliance
- [x] **Name Structure:** Display name is "RepeaterKit – Repeater Fields for ACF". Conforms strictly to WordPress.org guidelines requiring the pattern "X for ACF". Does NOT begin with "ACF" or "Advanced Custom Fields".
- [x] **Slug Candidate:** `repeaterkit`. Note: availability on WordPress.org cannot be verified prior to actual submission form submission; do not claim it is available.
- [x] **Non-Affiliation Disclaimers:** Explicitly included in `repeaterkit.php` header and `readme.txt`:
  > *"RepeaterKit is an independent plugin and is NOT affiliated with, sponsored by, or endorsed by Advanced Custom Fields (ACF), WP Engine, or WordPress.org."*
- [x] **Trademark Attribution:** Proper attribution for ACF and WP Engine trademarks added to readme.

---

## 2. Version & Tag Consistency
- [x] `Plugin Name` in `repeaterkit.php` matches `readme.txt` title.
- [x] `Version: 1.0.0` in `repeaterkit.php` matches `Stable tag: 1.0.0` in `readme.txt`.
- [x] `define( 'RPK_VERSION', '1.0.0' );` constant matches plugin header.
- [x] `define( 'RPK_SCHEMA_VERSION', '1.0' );` defined for storage forward migrations.
- [x] Text domain is `repeaterkit` in all files and matches plugin slug.

---

## 3. Security & Plugin Guidelines
- [x] **Zero Remote Network Requests:** No telemetry, tracking, beacon pings, or upsells.
- [x] **No Arbitrary PHP Execution:** Zero `eval()` calls. `unserialize()` strictly restricts classes via `['allowed_classes' => false]`.
- [x] **Nonces & Capability Checks:** All AJAX endpoints verify `check_ajax_referer()` and `current_user_can('edit_post', $post_id)`.
- [x] **Output Escaping:** Strict contextual escaping throughout (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
- [x] **Late Escaping Policy:** Default template helper `rpk_the_sub_field()` automatically escapes output.
- [x] **Uninstall Protocol:** `uninstall.php` deletes only internal plugin transients and options; never deletes user content or postmeta.

---

## 4. Accessibility & UI Quality
- [x] WCAG 2.2 AA compliant.
- [x] Full keyboard navigation walk-through passes (Add, Delete, Duplicate, Reorder).
- [x] Real `<button>` elements used with `aria-expanded` and `aria-controls`.
- [x] Screen reader status messages dispatched via `wp.a11y.speak()`.
- [x] Native WordPress admin color palette and focus indicators (`#2271b1`).

---

## 5. WordPress.org SVN Deployment Strategy
1. Build release ZIP using `bin/build-zip.sh` or `bin/build-zip.ps1`.
2. Check out SVN repository once approved:
   ```bash
   svn co https://plugins.svn.wordpress.org/repeaterkit/ svn-repeaterkit
   ```
3. Copy production files into `svn-repeaterkit/trunk/`.
4. Copy directory assets into `svn-repeaterkit/assets/`:
   - `icon-128x128.png` & `icon-256x256.png`
   - `banner-772x250.png` & `banner-1544x500.png`
   - `screenshot-1.png`, `screenshot-2.png`, `screenshot-3.png`, `screenshot-4.png`
5. Create release tag:
   ```bash
   svn cp trunk tags/1.0.0
   svn commit -m "Tagging version 1.0.0"
   ```

---

## 6. Support Forum SLA & Strategy
- **Response Target:** First response within 24 hours on WordPress.org support forums.
- **Triage Labels:** `bug`, `compatibility`, `feature-request`, `question`.
- **Telemetry-Free Diagnostics:** Diagnostic information collected via standard WordPress Site Health screen.
