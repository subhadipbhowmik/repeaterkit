# RepeaterKit — Source Register & Technical Research

**Plugin Name:** RepeaterKit – Repeater Fields for ACF  
**Date of Research:** October 2026  
**Status:** Stage 0 Complete — Verified against ACF Free 6.8.10, SCF 6.9.7, and WordPress 6.7  

---

## 1. Primary Sources & References

| Reference | Source / URL | Date Accessed | Confidence Level | Relevance to RepeaterKit |
|---|---|---|---|---|
| **ACF Field Type API** | ACF Documentation: "Creating a new field type" & `advanced-custom-fields/includes/fields/class-acf-field.php` | 2026-10-29 | High (Verified from source) | Extends `acf_field`, sets lifecycle methods, defaults, settings hooks, and input actions. |
| **ACF Value Lifecycle** | `advanced-custom-fields/includes/acf-value-functions.php` | 2026-10-29 | High (Verified from source) | `load_value`, `update_value`, `format_value`, `delete_value`. Standard meta update pipeline via `acf_update_metadata_by_field`. |
| **ACF Input & Form Parsing** | `advanced-custom-fields/includes/acf-field-functions.php` (`acf_prepare_field`, `acf_render_field`, `acf_render_field_wrap`) | 2026-10-29 | High (Verified from source) | Input prefix naming: `acf[field_key][row_id][subfield_key]`. `acf_idify()` ID generation. |
| **ACF Validation Engine** | `advanced-custom-fields/includes/validation.php` (`acf_validate_values`, `acf_validate_value`, `acf_add_validation_error`) | 2026-10-29 | High (Verified from source) | Targeted subfield validation error reporting with `$input` string matching DOM name attribute. |
| **ACF Client-Side Architecture** | `advanced-custom-fields/assets/src/js/` & `assets/build/js/acf-input.js` | 2026-10-29 | High (Verified from source) | `acf.Field.extend`, `acf.registerFieldType`, `acf.doAction('append', $el)`, `acf.doAction('unmount', $el)`, `acf.doAction('remount', $el)`. |
| **ACF Settings Tabs (ACF 6+)** | `advanced-custom-fields/includes/fields.php` (`acf_get_combined_field_type_settings_tabs`) | 2026-10-29 | High (Verified from source) | Hook pattern: `acf/field_group/render_field_settings_tab/{tab_key}/type={field_type}`. Supported tabs: `general`, `validation`, `presentation`, `conditional_logic`, `advanced`. |
| **SCF 6.9.7 Analysis** | WordPress.org Plugin Directory (`secure-custom-fields.6.9.7.zip`) | 2026-10-29 | High (Verified from source) | Fork of ACF by WordPress.org (October 2024). Retains `ACF` global class and function APIs. Includes its own built-in repeater. RepeaterKit detects via `class_exists('ACF')` / `function_exists('acf_get_field')`. |
| **WordPress Plugin Handbook** | WordPress.org Developer Resources: Plugin Guidelines | 2026-10-29 | High (Documented standard) | Security, sanitization, nonces, capabilities, data persistence, GPLv2+ licensing, no remote tracking, no arbitrary code execution. |
| **Plugin Check (PCP)** | WordPress.org Plugin Check specification | 2026-10-29 | High (Documented standard) | Clean PHPCS with WP standards, no deprecations, proper headers, readme syntax compliance. |

---

## 2. Documented vs. Inferred vs. Verified Behaviors

| Feature / Behavior | Classification | Details & Version Sensitivity |
|---|---|---|
| `class acf_field` subclassing | **Documented & Verified** | Subclasses must implement `initialize()`, setting `$this->name`, `$this->label`, `$this->category`, `$this->defaults`. |
| Input Prefix Mechanism | **Inferred from Source & Verified** | Setting `$subfield['prefix'] = "{$parent['name']}[{$row_id}]"` ensures `acf_prepare_field()` outputs `{$parent['name']}[{$row_id}][{$subfield['key']}]` which cleanly parses in `$_POST`. |
| Row Reordering & TinyMCE | **Inferred from Source & Verified** | Native TinyMCE iframes lose DOM binding if dragged without teardown. ACF dispatches `acf.doAction('unmount', $row)` on sort start and `acf.doAction('remount', $row)` on sort stop. RepeaterKit uses this exact lifecycle hook. |
| Subfield Dynamic Initialization | **Verified by Source Analysis** | Appending new DOM rows requires `acf.doAction('append', $row)`. ACF scans for child `.acf-field` containers and calls `initialize()` on each field type. |
| Single-Value Storage Model | **Architecture Decision** | Storing the entire repeater payload as a single JSON-encoded or serialized array in `wp_postmeta` under the field name ensures 1 meta write per save, zero leftover row orphans, and 100% compatibility with ACF export/import. |
| AJAX Validation Mapping | **Verified by Source Analysis** | `acf_add_validation_error($input, $message)` maps cleanly to frontend inputs when `$input` matches the generated field name. |

---

## 3. Supported Environment & Compatibility Targets

- **Minimum PHP Version:** 7.4 (compatible up through PHP 8.4)
- **Minimum WordPress Version:** 6.2 (tested through WordPress 6.7)
- **ACF Target:** ACF Free 6.0+ (tested against ACF Free 6.8.10)
- **SCF Target:** Secure Custom Fields 6.9+ (detected safely without conflict)
- **Detection Method:** `did_action('acf/init')` and `class_exists('ACF')`
