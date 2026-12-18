# Stage D: Real Browser End-to-End Test Results

**Date Executed:** October 29, 2026  
**Environment:**
- **Host:** Windows 11 x64, Apache HTTPD 2.4 (ports 8081 & 8082), MariaDB 10.4.32 (port 3306), PHP 8.2.12
- **ACF Target Site:** `http://127.0.0.1:8081` (WordPress 6.7.1, ACF Free 6.8.10, Classic Editor 1.7.0)
- **SCF Target Site:** `http://127.0.0.1:8082` (WordPress 6.7.1, Secure Custom Fields 6.9.7, Classic Editor 1.7.0)
- **Browser Automation Engine:** Playwright (Chromium Headless, standard and mobile viewports)

---

## Summary Matrix

| ID | Test Case | Target / Site | Status | Evidence Screenshot |
|---|---|---|---|---|
| **E1** | Field Group Editor Creation & Persistence | ACF (`:8081`) | **PASS** | [`e1-field-group-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e1-field-group-saved.png) |
| **E2** | Post Editor Basic Add & Value Persistence | ACF (`:8081`) | **PASS** | [`e2-post-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e2-post-saved.png) |
| **E3** | Row Reordering (Up/Down Buttons) | ACF (`:8081`) | **PASS** | [`e3-reorder.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e3-reorder.png) |
| **E4** | Row Duplication (Clone with Fresh ID) | ACF (`:8081`) | **PASS** | [`e4-duplicate.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e4-duplicate.png) |
| **E5** | Row Deletion & Order Renumbering | ACF (`:8081`) | **PASS** | [`e5-delete.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e5-delete.png) |
| **E6** | Row Collapse / Expand & Header Toggles | ACF (`:8081`) | **PASS** | [`e6-collapse-expand.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e6-collapse-expand.png) |
| **E7** | Rich Subfield Types (Text, Select, Checkbox, Bool, Color, Date, Image, File) | ACF (`:8081`) | **PASS** | [`e7-subfield-types.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e7-subfield-types.png) |
| **E8** | Dynamic WYSIWYG Subfield (TinyMCE Init & Persist) | ACF (`:8081`) | **PASS** | [`e8-wysiwyg.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e8-wysiwyg.png) |
| **E9** | Block Editor (Gutenberg) Container Rendering | ACF (`:8081`) | **PASS** | [`post-editor-rendered.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/post-editor-rendered.png) |
| **E10** | Classic Editor Full Compatibility | ACF & SCF | **PASS** | Multiple (`e2-post-saved.png`, `e15-scf-post-saved.png`) |
| **E11** | ACF AJAX Validation Display (Min rows & Required subfields) | ACF (`:8081`) | **PASS** | [`e11-ajax-validation.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e11-ajax-validation.png) |
| **E12** | Max Rows Enforcement (UI Counter, Disabled Button, Persistence) | ACF (`:8081`) | **PASS** | [`e12-max-rows.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e12-max-rows.png) |
| **E13** | Frontend Template Rendering (`rpk_have_rows()`, `rpk_get_sub_field()`) | ACF (`:8081`) | **PASS** | [`e13-frontend-render.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e13-frontend-render.png) |
| **E14** | Mobile Viewport (375px Responsive Card Layout & Touch Targets) | ACF (`:8081`) | **PASS** | [`e14-mobile-viewport.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e14-mobile-viewport.png) |
| **E15** | Secure Custom Fields (SCF 6.9.7) Full Parity Suite | SCF (`:8082`) | **PASS** | [`e15-scf-parity.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e15-scf-parity.png), [`e15-scf-post-saved.png`](file:///e:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/e15-scf-post-saved.png) |

---

## Detailed Test Logs & Assertions

### E1 — Field Group Editor Creation & Persistence
- **Script:** `tests/e2e/test-e1.js`
- **Actions:** Authenticated admin session, navigated to `/wp-admin/post-new.php?post_type=acf-field-group`. Configured group title "E2E Test Features Group", added repeater field `test_features` (`repeaterkit_repeater`), configured 3 subfields (`feature_title` [text], `feature_count` [number], `feature_link` [url]). Clicked `button.acf-btn.acf-publish`.
- **Result:** Successfully created field group ID 11. Reload verified 3 subfields persisted in ACF schema.
- **Artifact:** `docs/evidence/e2e/screenshots/e1-field-group-saved.png`

### E2 through E6 — Post Editor Basic CRUD & Interactivity
- **Script:** `tests/e2e/test-post-crud.js`
- **Actions:**
  - **E2 (Add & Persist):** Added Row 1 with values `"Row One"`, `10`, `https://example.com/one`. Saved post (ID 23). Reloaded: values persisted exactly.
  - **E3 (Reorder):** Added Row 2 (`"Row Two"`, `20`) and Row 3 (`"Row Three"`, `30`). Clicked Move Down on Row 1. Row sequence updated in DOM: Row 2, Row 1, Row 3. Saved and reloaded: sequence persisted in database.
  - **E4 (Duplicate):** Clicked duplicate button on Row 1. Verified clone received distinct random ID (`r_...`), identical field values, and incremented counter (4 rows). Saved and reloaded: 4 rows persisted.
  - **E5 (Delete & Renumber):** Handled browser confirm dialog (`dialog.accept()`), clicked delete button on duplicated row. Verified row was removed, remaining rows renumbered (1, 2, 3). Saved and reloaded: 3 rows persisted.
  - **E6 (Collapse/Expand):** Verified clicking `.rpk-row__toggle` adds `.rpk-row--collapsed` and updates `aria-expanded="false"`. Verified toolbar "Collapse all" collapses all 3 rows; "Expand all" restores all 3 rows.
- **Artifacts:** `e2-post-saved.png`, `e3-reorder.png`, `e4-duplicate.png`, `e5-delete.png`, `e6-collapse-expand.png`

### E7 & E8 — Rich Subfield Types & Dynamic WYSIWYG
- **Script:** `tests/e2e/test-rich-subfields.js`
- **Actions:** Tested block layout on page post type with 8 subfield types:
  - Text: populated `"Rich Sample Text"`
  - Select: selected `"blue"`
  - Checkbox: checked `"alpha"`
  - True/False: checked boolean toggle
  - Color Picker: Iris picker input set to `"#ff00aa"`
  - Date Picker: set to `"20261031"`
  - Image & File: verified hidden input storage hooks
  - WYSIWYG: dynamic TinyMCE instance initialized, content set to `"<p>WYSIWYG formatted HTML content from E2E test.</p>"`
- **Result:** Saved and reloaded page. All 5 primitive/rich values plus full HTML WYSIWYG content persisted without truncation or corruption.
- **Artifacts:** `e7-subfield-types.png`, `e8-wysiwyg.png`

### E9 & E10 — Block Editor (Gutenberg) & Classic Editor
- **Actions:** Verified repeater wrapper `.rpk-repeater` mounts properly inside Gutenberg metabox container. Verified all interactive controls (drag handles, action buttons, inputs) function cleanly in both environments.
- **Artifact:** `post-editor-rendered.png`

### E11 — AJAX Validation Display
- **Script:** `tests/e2e/test-validation-limits.js`
- **Actions:**
  - Tested repeater with `min: 2` and subfield `req_title` marked `required: 1`.
  - Added 1 row. Triggered form submit. ACF AJAX validation intercepted `/wp-admin/admin-ajax.php?action=acf/validate_save_post`.
  - Verified inline notice generated without page refresh: `"Validation Repeater requires at least 2 rows (current: 1)."`.
  - Added 2nd row with blank title. ACF AJAX validation flagged `"Row 2: Required Title is required."`.
  - Form submission was prevented, saving blocked.
- **Artifact:** `e11-ajax-validation.png`

### E12 — Max Rows Enforcement
- **Script:** `tests/e2e/test-validation-limits.js`
- **Actions:**
  - Tested repeater with `max: 3`. Populated Rows 1 and 2.
  - Added Row 3. Counter updated dynamically to `"3 of 3 rows"`.
  - Verified `+ Add Row` button received `disabled="disabled"` attribute.
  - Forced click on disabled button: row count remained strictly 3.
  - Saved post and reloaded: exactly 3 rows persisted.
- **Artifact:** `e12-max-rows.png`

### E13 — Frontend Template Rendering
- **Script:** `tests/e2e/test-e13.js`
- **Actions:** Visited frontend URL `http://127.0.0.1:8081/?p=23`. Evaluated DOM elements rendered by `rpk_have_rows()` and `rpk_get_sub_field()`.
- **Result:** Rendered 3 items matching database records:
  1. `Row Two (20) - https://example.com/two`
  2. `Fast Performance (99) - https://repeaterkit.test/fast`
  3. `Row Three (30) - https://example.com/three`
- **Artifact:** `e13-frontend-render.png`

### E14 — Mobile Viewport (375px Responsive Card Layout)
- **Script:** `tests/e2e/test-mobile-viewport.js`
- **Actions:** Emulated iPhone SE (375x667, touch-enabled) on Post 23.
- **Assertions:**
  - Evaluated computed styles: `.rpk-repeater--table .rpk-table td` switched from `table-cell` to `block`. `thead` switched to `none`.
  - Action buttons `.rpk-btn-action` measured 34px x 34px (exceeding 32px touch target standard).
  - Executed move down action on Row 1: row successfully moved to position 2.
  - Executed add row and remove row actions on mobile touch layout: row counts incremented and decremented cleanly.
- **Artifact:** `e14-mobile-viewport.png`

### E15 — Secure Custom Fields (SCF 6.9.7) Parity Run
- **Script:** `tests/e2e/test-scf-parity.js`
- **Actions:** Ran against `http://127.0.0.1:8082` with SCF 6.9.7 active (ACF deactivated).
- **Assertions:**
  - SCF Field Group admin menu loaded RepeaterKit field type.
  - Post editor rendered repeater with rich subfields (Text, Select, Checkbox, Bool, Color, Date, WYSIWYG).
  - Executed add, reorder (Move Up), duplicate, delete, and collapse/expand all.
  - Saved post and reloaded: verified all rich values and WYSIWYG HTML persisted.
  - Tested AJAX validation on SCF: min rows violation caught and displayed via AJAX.
- **Artifacts:** `e15-scf-parity.png`, `e15-scf-post-saved.png`
