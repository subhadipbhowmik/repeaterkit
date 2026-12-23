# Changelog

All notable changes to RepeaterKit are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.0] - 2026-12-23

### Added
- **Complete Runtime & Frontend Parity for Per-Type Subfield Options (`includes/class-rpk-subfields.php`)**:
  - Enforced `maxlength` on `text` and `textarea` subfields during sanitization (multibyte-safe).
  - Supported `rgba()` / `hsla()` color strings on `color_picker` when `enable_opacity` is enabled.
  - Applied `new_lines` (`wpautop`, `br`, raw) on `textarea` subfields during `format_value()`.
  - Applied `return_format` (`value`, `label`, `array`) on `select`, `checkbox`, `radio`, and `button_group` subfields.
  - Applied `return_format` on `date_picker`, `date_time_picker`, and `time_picker` subfields.
  - Applied `wp_oembed_get()` with configured `width` and `height` on `oembed` subfields.
  - Added numeric casting on `range` subfields in `format_value()`.
- **ACF Pro Repeater JSON Converter (`includes/class-rpk-migrator.php`)**:
  - Added `Migrator::convert_acf_json()` and a new UI section under `Tools -> RepeaterKit Migrator` to convert ACF Pro `"repeater"` field group exports into `"repeaterkit_repeater"` JSON (or import directly via `acf_import_field_group()`).

## [1.2.1] - 2026-12-23

### Improved
- Grouped Subfield Type dropdown into ACF categories (`Basic`, `Content`, `Choice`, `Advanced`).
- Refined Subfield Options drawer so each field type only displays its own ACF-accurate settings (no `Default Value` on Image/File/Password/oEmbed/Date/Time; compact `Table Width (%)` in the drawer footer; fixed grid `min-width: 0` input clipping).
- Added full per-type subfield options: `maxlength`, `rows`, `new_lines`, choice `return_format` & `layout`, media `library`, `mime_types`, `preview_size`, WYSIWYG `tabs`/`toolbar`/`media_upload`, oEmbed `width`/`height`, picker `display_format`/`return_format`/`first_day`, True/False `message`/`ui`, and Color Picker `enable_opacity`.

## [1.2.0] - 2026-12-23

### Added
- Elementor `RepeaterKit Repeater` widget integration (`includes/class-rpk-elementor.php` and `includes/class-rpk-elementor-widget.php`).
- Bricks Builder Query Loop (`repeaterkit_repeater`) and `{rpk_subfield:<name>}` dynamic data tag (`includes/class-rpk-bricks.php`).
- WP-CLI commands `wp repeaterkit migrate` and `wp repeaterkit stats` (`includes/class-rpk-cli.php`).
- Multilingual `wpml-config.xml` for WPML and Polylang.
- REST API `format_value_for_rest()` support in `RepeaterKit_Field`.
- Accessible inline Export/Import modal dialog (`role="dialog"`, `aria-modal="true"`, Escape to close, Copy & Download File).

## [1.1.0] - 2026-12-23

### Added
- `[repeaterkit]` Shortcode with `list`, `grid`, `table`, and `accordion` layouts.
- Native Gutenberg Block (`repeaterkit/repeater-display`) for Block Themes.
- Per-row Subfield Conditional Logic (`==`, `!=`, `empty`, `!empty`).
- CSV Export & Import endpoints with formula-injection protection.
- Live Code Snippet Generator (`Get Code`) in the Sub Fields builder.
- Presentation settings: Start Rows Collapsed, Default Rows (New Posts), Admin Pagination & Live Row Search.
- `Tools -> RepeaterKit Migrator` for ACF Pro multi-meta <-> RepeaterKit single-meta migration.

### Fixed
- Removed `Requires Plugins: advanced-custom-fields` header so Secure Custom Fields (SCF) users are never blocked.
- Fixed overlapping double `<select>` dropdown arrows in the Block Editor and Sub Fields builder.
- Fixed `oembed` subfield sanitization to use `esc_url_raw()`.

## [1.0.2] - 2026-12-18

### Added
- WordPress 6.5+ `Requires Plugins: advanced-custom-fields` header in `repeaterkit.php`.

### Fixed
- Fixed `+ Add Subfield` and `+ Add Row` dashicon vertical alignment inside buttons.
- Increased Sub Fields Actions column width and icon spacing so the delete icon has balanced right padding.

## [1.0.1] - 2026-12-17

### Fixed
- Fixed duplicate field settings rendering in ACF 6+ General tab (`render_field_settings` vs `render_field_general_settings`).
- Fixed Layout radio button selection state caused by duplicate field settings markup.
- Fixed Sub Fields builder table layout overflowing its container and squeezing Label/Name inputs.
- Fixed Sub Fields drag-and-drop reordering and automatic row re-indexing.
- Preserved `<select>` and `<textarea>` values when duplicating repeater rows in the post editor.
- Improved Row layout in the post editor with ACF-native left-aligned labels (`-left`).

### Added
- Collapsible Subfield Options drawer in the Field Group editor for Choices (Select, Checkbox, Radio, Button Group), Instructions, Default Value, Placeholder, Column Width (%), Min/Max/Step, and Return Format.
- Duplicate Subfield action and live sync of Collapsed Row Summary Field options.
- Hidden Collapse/Expand All toolbar buttons when Table layout is active.

## [1.0.0] - 2026-10-29

### Added
- Canonical field type `repeaterkit_repeater` for Advanced Custom Fields (ACF) and Secure Custom Fields (SCF).
- Three presentation layouts: Table, Block, and Row layouts.
- In-admin Subfields Builder within the ACF Field Group editor.
- High-performance Single-Meta database persistence model.
- 19 supported subfield types: Text, Textarea, Number, Email, URL, True/False, Select, Checkbox, Radio, Color Picker, Date Picker, Image, File (wp.media), WYSIWYG Editor (TinyMCE), Time Picker, Date-Time Picker, Range, Button Group, and Link.
- WCAG 2.2 Level AA accessibility compliance with live screen reader announcements via `wp.a11y.speak()`.
- Keyboard-operable row reordering with "Move up" and "Move down" actions.
- Drag-and-drop row reordering using jQuery UI Sortable with TinyMCE unmount/remount protection.
- Per-field JSON export and import for editor row data with nonce and capability checks.
- Public template API: `rpk_have_rows()`, `rpk_the_row()`, `rpk_get_sub_field()`, `rpk_the_sub_field()`, `rpk_get_rows()`, and `rpk_get_row_count()`.
- Server-side validation with targeted error mapping on subfield inputs.
- Robust data recovery safely handling malformed, serialized, or legacy data without fatal errors.
- Comprehensive automated test suite for PHP and JavaScript.
