# RepeaterKit — Risk Register

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Maintained by:** Project Maintainers  
**Last Updated:** October 2026  

---

## Risk Matrix

| Risk ID | Description | Likelihood | Impact | Priority | Mitigation Strategy | Detection Mechanism | Owner |
|---|---|---|---|---|---|---|---|
| **RISK-01** | **ACF API Changes:** Future ACF major releases modifying `acf_field` lifecycle hooks. | Medium | High | High | Code only against public, stable APIs (`acf_register_field_type`, `acf_field`). Avoid monkey-patching or calling internal undocumented methods. | CI test matrix running daily against ACF trunk/latest releases. | Core Team |
| **RISK-02** | **ACF vs. SCF Divergence:** SCF diverging from ACF's core hook signatures over time. | Medium | Medium | Medium | Detect environment via API checks (`class_exists('ACF')`, `function_exists('acf_register_field_type')`) rather than plugin slugs. | Integration tests against both reference plugins. | Core Team |
| **RISK-03** | **Dynamic Row Init Failures:** Third-party field plugins or TinyMCE failing to bind inside newly appended rows. | Medium | High | High | Dispatch native `acf.doAction('append', $row)`, `unmount`, and `remount`. Isolate TinyMCE IDs with unique tokens. | Automated Playwright browser tests verifying editor DOM state. | Lead Dev |
| **RISK-04** | **`max_input_vars` Truncation:** Large repeaters exceeding PHP's input variable limit on submit, causing silent data loss. | High | Critical | High | Implement runtime monitoring in `Storage::check_max_input_vars()` alerting at 85% limit. Provide single-payload JSON import/export as fallback. | Warning notice logged under `WP_DEBUG_LOG`. | Core Team |
| **RISK-05** | **Data Corruption on Migration:** Future schema version bumps corrupting existing stored postmeta rows. | Low | Critical | High | Forward-only, non-destructive migrations. Malformed data falls back safely to empty array (`[]`) and never overwrites stored DB data unless explicitly saved by user. | Automated unit tests asserting idempotent migration logic. | Lead Dev |
| **RISK-06** | **XSS & CSRF Exploitation:** Malicious payloads stored via subfield inputs or unverified AJAX endpoints. | Medium | High | High | Late contextual escaping (`esc_html`, `esc_attr`, `wp_kses_post`), strict server-side type sanitization, and strict nonce + capability checks on all AJAX endpoints. | Static analysis via PHPCS with WordPress-Security rules. | Security Lead |
| **RISK-07** | **WordPress.org Rejection:** Rejection due to naming/trademark violations or directory rules. | Medium | High | High | Named "RepeaterKit – Repeater Fields for ACF" (compliant with "X for ACF" rule). Clear non-affiliation disclaimer in `readme.txt` and admin. GPLv2+ compliance throughout. | Pre-submission validation via Plugin Check (PCP). | Project Lead |
| **RISK-08** | **Scope Creep & Over-Engineering:** Expanding into nested repeaters, page builder addons, or heavy visual builders before stabilizing core 1.0. | High | Medium | Medium | Strict adherence to ADRs and stage gates. Nested repeaters and complex builders strictly deferred to post-1.0 milestones. | Milestone triage and issue review. | Product Lead |
| **RISK-09** | **Maintenance Burden:** Excessive issues arising from unsupported subfields or non-standard theme integrations. | Medium | Medium | Medium | Ship clear, honest documentation defining supported vs. unsupported subfields and explicit limitations in FAQ. | Support forum issue categorization and triage SLA. | Support Lead |
| **RISK-10** | **Competitor Saturation:** Competitors releasing similar tools with fragile or bloated features. | Medium | Low | Low | Differentiate strictly on data integrity, WCAG 2.2 AA accessibility, zero database bloat, and enterprise-grade security. | User feedback interviews and review analysis. | Marketing Lead |
