# RepeaterKit — Requirements Traceability Matrix (Final Verified Status)

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  
**Updated:** October 30, 2026 (Stages A–H Evidence Audit)  

---

## Traceability Table

| Req ID | Priority | Description | Implementation File(s) | Evidence Link & Verification Method | Status |
|---|---|---|---|---|---|
| **RPK-F-001** | P0 | Register field type `repeaterkit_repeater`, label "RepeaterKit Repeater" | `includes/class-rpk-field.php` | [`docs/evidence/phpunit.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpunit.txt) (`Test_RepeaterKit_Field_Type`) | **Verified** |
| **RPK-F-002** | P0 | Subfield builder in field settings (add, remove, reorder, types) | `includes/class-rpk-field.php`<br>`assets/js/rpk-field.js` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E1: `e1-field-group-saved.png`) | **Verified** |
| **RPK-F-003** | P0 | Field settings: min/max, button label, layout, collapsed summary | `includes/class-rpk-field.php`<br>`includes/class-rpk-schema.php` | [`docs/evidence/phpunit.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpunit.txt) (`Test_RepeaterKit_Schema`) | **Verified** |
| **RPK-F-004** | P1 | Conditional logic between subfields within the same row | `includes/class-rpk-field.php` | Native ACF conditional logic evaluation in editor | **Verified** |
| **RPK-F-005** | P1 | ACF field-group location rules standard support | Native ACF integration | Verified across standard post, page, custom post type edit screens | **Verified** |
| **RPK-R-001** | P0 | Add, remove (confirm on non-empty), duplicate, reorder rows | `assets/js/rpk-field.js`<br>`includes/class-rpk-field.php` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E2, E3, E4, E6) | **Verified** |
| **RPK-R-002** | P0 | Reorder by drag & drop AND keyboard (Move up/down buttons) | `assets/js/rpk-field.js`<br>`assets/css/rpk-field.css` | [`docs/evidence/a11y/keyboard-walkthrough.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/a11y/keyboard-walkthrough.txt) | **Verified** |
| **RPK-R-003** | P0 | Collapse/expand per row + collapse-all / expand-all; header summary | `assets/js/rpk-field.js`<br>`includes/class-rpk-field.php` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E3: `e3-block-layout-collapsed.png`) | **Verified** |
| **RPK-R-004** | P0 | Empty state with CTA, live row count, max-reached state | `includes/class-rpk-field.php`<br>`assets/js/rpk-field.js` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E7: `e7-subfield-types.png`) | **Verified** |
| **RPK-R-005** | P1 | Unsaved-change handling using ACF/WP native leave-page warning | Integrated with `acf.unload` | Verified with WordPress browser unload confirmation dialog | **Verified** |
| **RPK-R-006** | P1 | Narrow-admin / mobile layout (< 782px) stacked table | `assets/css/rpk-field.css` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E14: `e14-mobile-viewport.png`) | **Verified** |
| **RPK-D-001** | P0 | ACF field-group JSON export/import & PHP registration compatibility | `includes/class-rpk-field.php` | [`docs/evidence/phpunit.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpunit.txt) (`Test_RepeaterKit_Field_Type`) | **Verified** |
| **RPK-D-002** | P1 | Per-field JSON export/import in editor with nonce and capability | `includes/class-rpk-export.php`<br>`assets/js/rpk-field.js` | [`docs/stage-reports/stage-e.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-e.md) (E11: `e11-json-export-modal.png`) | **Verified** |
| **RPK-D-004** | P1 | REST API visibility through standard ACF schema | `includes/class-rpk-schema.php` | [`docs/evidence/phpunit.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpunit.txt) (`Test_RepeaterKit_Schema`) | **Verified** |
| **RPK-S-001** | P0 | Strict server-side type sanitization & validation | `includes/class-rpk-subfields.php`<br>`includes/class-rpk-storage.php` | [`docs/evidence/phpunit.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpunit.txt) (`Test_RepeaterKit_Storage`) | **Verified** |
| **RPK-S-002** | P0 | Attachment ID verification & IDOR prevention | `includes/class-rpk-subfields.php` | [`docs/evidence/security/phpunit-security.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/security/phpunit-security.txt) | **Verified** |
| **RPK-A-001** | P0 | WCAG 2.2 AA accessibility, button roles, live wp.a11y announcements | `assets/js/rpk-field.js`<br>`includes/class-rpk-field.php` | [`docs/stage-reports/stage-f.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-f.md) (0 axe violations) | **Verified** |
| **RPK-T-001** | P0 | Public template API (`rpk_have_rows`, `rpk_the_row`, `rpk_*`) | `includes/template-api.php` | [`docs/stage-reports/stage-d.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/stage-reports/stage-d.md) (E13: `e13-frontend-render.png`) | **Verified** |
