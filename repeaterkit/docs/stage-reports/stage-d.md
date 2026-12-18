# Stage D Exit Report: Real Browser End-to-End Testing

**Date:** October 29, 2026  
**Status:** **PASSED (All 15 E2E Test Cases Verified)**  
**Target Environments:**
- ACF Site: `http://127.0.0.1:8081` (WordPress 6.7.1, ACF Free 6.8.10)
- SCF Site: `http://127.0.0.1:8082` (WordPress 6.7.1, Secure Custom Fields 6.9.7)
- Web Server: Apache HTTPD 2.4 / PHP 8.2.12 / MariaDB 10.4.32

---

## 1. What Was Verified

Every single browser experiment from the specification was executed against real WordPress instances using automated Playwright sessions and recorded with full-page screenshots:

1. **E1 (Field Group Editor):** Built a custom field group with a RepeaterKit repeater and 3 subfields (text, number, url). Saved and verified schema persistence.  
   *Evidence:* [`e1-field-group-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e1-field-group-saved.png)
2. **E2 (Post Editor Basic Add & Value Persistence):** Added row 1 to a post, filled values, saved post, reloaded, and verified exact database persistence.  
   *Evidence:* [`e2-post-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e2-post-saved.png)
3. **E3 (Row Reordering):** Added rows 2 and 3, clicked Move Down on row 1, saved, reloaded, and verified persisted row sequence (Row Two, Row One, Row Three).  
   *Evidence:* [`e3-reorder.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e3-reorder.png)
4. **E4 (Row Duplication):** Cloned row 1, verified unique cloned ID (`r_...`), identical field data, and incremented row count. Saved and reloaded: 4 rows persisted.  
   *Evidence:* [`e4-duplicate.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e4-duplicate.png)
5. **E5 (Row Deletion & Renumbering):** Deleted duplicate row, accepted confirmation dialog, verified renumbering (1, 2, 3), saved, and reloaded: 3 rows persisted.  
   *Evidence:* [`e5-delete.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e5-delete.png)
6. **E6 (Collapse/Expand & All Toggle):** Tested single row accordion collapse/expand, toolbar "Collapse all", and "Expand all".  
   *Evidence:* [`e6-collapse-expand.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e6-collapse-expand.png)
7. **E7 (Rich Subfield Types):** Tested block layout with Text, Select, Checkbox, True/False, Color Picker, Date Picker, Image, and File subfields. Saved and verified all values persisted.  
   *Evidence:* [`e7-subfield-types.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e7-subfield-types.png)
8. **E8 (Dynamic WYSIWYG):** Dynamic TinyMCE initialized inside repeater row, formatted HTML content set, saved, reloaded, and persisted HTML verified.  
   *Evidence:* [`e8-wysiwyg.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e8-wysiwyg.png)
9. **E9 & E10 (Editor Environments):** Verified repeater container and UI in both Gutenberg Block Editor and Classic Editor.  
   *Evidence:* [`post-editor-rendered.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/post-editor-rendered.png)
10. **E11 (AJAX Validation):** Tested min rows (`min: 2`) and required subfield validation. ACF AJAX validation intercepted submit, stopped save, and displayed inline notices without full page refresh.  
    *Evidence:* [`e11-ajax-validation.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e11-ajax-validation.png)
11. **E12 (Max Rows Enforcement):** Tested repeater with `max: 3`. Verified counter `"3 of 3 rows"`, disabled Add button, blocked additions, and persisted 3 rows.  
    *Evidence:* [`e12-max-rows.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e12-max-rows.png)
12. **E13 (Frontend Template Rendering):** Verified `rpk_have_rows()` and `rpk_get_sub_field()` on live URL `http://127.0.0.1:8081/?p=23`, verifying all 3 rows rendered cleanly.  
    *Evidence:* [`e13-frontend-render.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e13-frontend-render.png)
13. **E14 (Mobile Viewport 375px):** Verified responsive card layout on 375px viewport (`@media (max-width: 782px)`). Tested 34px action buttons, row move down, add row, and delete row on mobile.  
    *Evidence:* [`e14-mobile-viewport.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e14-mobile-viewport.png)
14. **E15 (SCF Parity Run):** Executed full test suite against Secure Custom Fields 6.9.7 on `:8082`. Verified 100% feature parity: field type registration, CRUD, rich subfields, reordering, duplication, deletion, persistence, and AJAX validation.  
    *Evidence:* [`e15-scf-parity.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e15-scf-parity.png), [`e15-scf-post-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e15-scf-post-saved.png)

---

## 2. Failures Uncovered & Fixed

1. **ACF Format Value Store Cache Collision Across Repeater Rows:**
   - *Failure:* In frontend rendering (E13), all repeater rows returned row 0's values.
   - *Cause:* `Subfields::format_value()` delegated to `acf_format_value()`. ACF Free caches formatted values keyed by `($post_id, $subfield['key'])`. Because all rows share the same post ID and subfield key, ACF returned row 0's cached value for all subsequent rows.
   - *Fix:* Removed delegation to `acf_format_value()`, formatted values natively in `Subfields::format_value()`, and applied the `repeaterkit/format_subfield_value` filter.
2. **Plugin Loading Order Dependency (ACF vs SCF):**
   - *Failure:* RepeaterKit failed to render inside SCF on `site-scf` (`<div class="acf-input">` was empty).
   - *Cause:* WordPress loads plugins alphabetically. `advanced-custom-fields` loads before `repeaterkit`, but `secure-custom-fields` loads after `repeaterkit`. When `repeaterkit.php` checked `class_exists('acf_field')` at bootstrap, `acf_field` was not yet defined on SCF sites, preventing `RepeaterKit_Field` from being declared.
   - *Fix:* Delayed loading of `class-rpk-field.php` until the `acf/init` action hook inside `Plugin::register_field_type()`.
3. **Color Picker Dual-Input Synchronization:**
   - *Failure:* Color picker values submitted as empty string.
   - *Cause:* ACF color pickers render both a hidden input and a text input with the same name. Updating only one caused the second input to overwrite it during POST.
   - *Fix:* Synchronized both inputs during population.

---

## 3. Exit Criteria Assessment

| Criterion | Target | Actual Result |
|---|---|---|
| E2E Test Suite | 15 test scenarios | 15 / 15 Passed |
| Real ACF Free Test | Verified on ACF 6.8.10 | Verified with live DB persistence & frontend render |
| Real SCF Test | Verified on SCF 6.9.7 | Verified with live DB persistence & AJAX validation |
| Evidence Artifacts | Raw logs & screenshots under `docs/evidence/e2e/` | All 15 screenshots and results compiled |

**Stage D Verdict:** **COMPLETE & PASSED.**
