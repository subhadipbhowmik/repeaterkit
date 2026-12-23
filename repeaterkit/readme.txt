=== RepeaterKit - Repeater Fields for ACF ===
Contributors: shubhadipbhowmikdev
Tags: acf, repeater, custom fields, repeater field, scf
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free, accessible, high-performance repeater field type for Advanced Custom Fields (ACF Free) and Secure Custom Fields (SCF).

== Description ==

**RepeaterKit** is a lightweight, high-performance, and developer-friendly repeater field plugin designed specifically for the free version of **Advanced Custom Fields (ACF Free)** and **Secure Custom Fields (SCF)**.

Need to build repeatable rows of content - like FAQs, customer reviews, team rosters, pricing tables, product specs, or feature lists - without paying for an expensive subscription? RepeaterKit brings full repeater capabilities straight to your free ACF or SCF setup with zero bloat and zero upsells.

---

### 🌟 Key Highlights

* **100% Free & Open Source:** Full repeater functionality for ACF Free and SCF without recurring costs.
* **Lightning-Fast Single-Meta Architecture:** Unlike traditional repeaters that insert dozens of separate rows into your `wp_postmeta` database table, RepeaterKit stores all row data in a single clean, optimized record. Your database stays lean and queries run at peak speed.
* **Accessibility First (WCAG 2.2 AA):** Engineered from the ground up for full keyboard accessibility and screen readers. Features ARIA landmarks, keyboard-operable row reordering, and live announcements via WordPress `wp.a11y.speak`.
* **Three Polished Layouts:** Seamlessly switch between **Table**, **Block**, and **Row** layouts to fit any admin editing workflow.
* **19+ Subfield Types:** Mix and match text, images, media files, rich WYSIWYG editors, color pickers, date-time pickers, dropdowns, and checkboxes inside your repeaters.
* **One-Click JSON Import & Export:** Instantly backup, copy, or migrate row data across staging and production sites.
* **Clean, Documented Template API:** Use familiar, human-readable helper functions or query rows directly with native `get_field()`.
* **Privacy-Respecting & Bloat-Free:** Zero tracking, zero telemetry, zero external API calls, and no intrusive dashboard notices.

---

### 🎯 Common Use Cases

* **FAQ Accordions:** Let editors add, reorder, and update questions and answers with rich text.
* **Customer Testimonials & Reviews:** Capture client quotes, avatars, company names, and star ratings.
* **Team & Staff Directories:** Manage employee cards with photos, job titles, bios, and social links.
* **Pricing & Comparison Tables:** Build flexible pricing columns, feature checklists, and CTA buttons.
* **Product Specifications:** Create key-value specification tables for eCommerce and portfolio items.
* **Project Timelines & Milestones:** Detail step-by-step roadmaps, release notes, and case studies.

---

### 🧩 19+ Supported Subfield Types

RepeaterKit includes built-in support for all primary field types:

* **Text & Content:** Text, Text Area, WYSIWYG Editor (TinyMCE), Number, Email, URL.
* **Choices & Selectors:** Select (Dropdown), Checkbox, Radio Buttons, Button Group, True / False (Toggle).
* **Media & Attachments:** Image (WordPress Media Library picker), File attachment.
* **Pickers & Controls:** Date Picker, Time Picker, Date-Time Picker, Color Picker, Range Slider.
* **Links & Relationships:** Custom URL / Link input.

---

### 🚀 Quick Start Guide

1. Make sure **Advanced Custom Fields (ACF Free 6.0+)** or **Secure Custom Fields (SCF)** is installed and active.
2. In your WordPress admin, navigate to **ACF > Field Groups** (or **Custom Fields > Field Groups**).
3. Create a new field group (or edit an existing one), click **+ Add Field**, and select **RepeaterKit Repeater** as the field type.
4. In the **Sub Fields** builder, click **+ Add Subfield** to add your fields (Label, Name, Type, Required). Drag rows by the `#` handle to reorder, or click the **Gear (Options)** icon on any subfield to configure **Choices** (for Select/Checkbox/Radio/Button Group), **Instructions**, **Default Value**, **Placeholder**, **Column Width (%)**, or **Return Format**.
5. Choose your preferred **Layout** (**Table**, **Block**, or **Row**), set optional minimum/maximum rows under the **Validation** tab, and choose a **Collapsed Row Summary Field** under the **Presentation** tab.
6. Click **Save Changes**, then open any post or page where the field group is assigned to add, reorder, duplicate, or export/import rows.

---

### 💻 Developer Template API

RepeaterKit provides a modern, secure, and context-aware loop API modeled after classic WordPress conventions.

#### Example 1: Basic Template Loop

Outputting a list of repeatable items on your single template or page template:

    <?php if ( repeaterkit_have_rows( 'faq_list' ) ) : ?>
        <div class="faq-accordion">
            <?php while ( repeaterkit_have_rows( 'faq_list' ) ) : repeaterkit_the_row(); ?>
                <div class="faq-item">
                    <h3><?php repeaterkit_the_sub_field( 'question' ); ?></h3>
                    <div class="faq-answer">
                        <?php repeaterkit_the_sub_field( 'answer', 'wysiwyg' ); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

#### Example 2: Getting Subfield Values with Conditional Logic

When you need to perform calculations, check conditions, or manipulate values before displaying:

    <?php if ( repeaterkit_have_rows( 'team_members' ) ) : ?>
        <div class="team-grid">
            <?php while ( repeaterkit_have_rows( 'team_members' ) ) : repeaterkit_the_row(); ?>
                <?php
                $name     = repeaterkit_get_sub_field( 'name', 'Team Member' );
                $role     = repeaterkit_get_sub_field( 'role', '' );
                $image_id = repeaterkit_get_sub_field( 'photo' );
                $bio      = repeaterkit_get_sub_field( 'bio', '' );
                ?>
                <div class="team-card">
                    <?php if ( $image_id ) : ?>
                        <?php echo wp_get_attachment_image( (int) $image_id, 'medium', false, array( 'class' => 'team-avatar' ) ); ?>
                    <?php endif; ?>
                    <h4><?php echo esc_html( $name ); ?></h4>
                    <?php if ( $role ) : ?>
                        <span class="team-role"><?php echo esc_html( $role ); ?></span>
                    <?php endif; ?>
                    <?php if ( $bio ) : ?>
                        <p class="team-bio"><?php echo esc_html( $bio ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

#### Example 3: Contextual Escaping with `repeaterkit_the_sub_field()`

`repeaterkit_the_sub_field()` accepts an optional second parameter to ensure proper escaping for your target context:

    <?php // Escaping as safe HTML (default) ?>
    <p><?php repeaterkit_the_sub_field( 'description', 'html' ); ?></p>

    <?php // Escaping inside an HTML attribute ?>
    <input type="text" value="<?php repeaterkit_the_sub_field( 'default_text', 'attr' ); ?>" />

    <?php // Escaping as a clean URL ?>
    <a href="<?php repeaterkit_the_sub_field( 'website_url', 'url' ); ?>">Visit Website</a>

    <?php // Escaping rich WYSIWYG markup (wp_kses_post) ?>
    <div class="rich-content"><?php repeaterkit_the_sub_field( 'long_bio', 'wysiwyg' ); ?></div>

#### Example 4: Row Counts and Indices

    <?php if ( repeaterkit_have_rows( 'features' ) ) : ?>
        <p>Total Features: <?php echo esc_html( repeaterkit_get_row_count( 'features' ) ); ?></p>
        <ul>
            <?php while ( repeaterkit_have_rows( 'features' ) ) : repeaterkit_the_row(); ?>
                <li>
                    <strong>#<?php echo esc_html( repeaterkit_get_row_index() ); ?>:</strong>
                    <?php repeaterkit_the_sub_field( 'feature_name' ); ?>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php endif; ?>

#### Example 5: Native `get_field()` Direct Access

If you prefer working with raw arrays or passing data to REST APIs, JavaScript applications, or block themes:

    <?php
    $rows = get_field( 'pricing_packages' );
    if ( ! empty( $rows ) && is_array( $rows ) ) {
        foreach ( $rows as $row ) {
            echo '<div class="package">';
            echo '<h3>' . esc_html( $row['package_name'] ?? '' ) . '</h3>';
            echo '<p>Price: $' . esc_html( $row['price'] ?? 0 ) . '</p>';
            echo '</div>';
        }
    }
    ?>

---

### 📦 JSON Export and Import

RepeaterKit includes built-in per-field JSON export and import:
* **Export:** Click the **Export JSON** button in the repeater controls to instantly copy the field's complete row structure and data to your clipboard.
* **Import:** Click **Import JSON**, paste your JSON payload, and RepeaterKit validates the schema, verifies nonces and user capabilities, sanitizes all inputs, and regenerates your rows cleanly.

---

### ⚖️ Trademark Disclaimer

RepeaterKit is an independent open-source plugin. It is not affiliated with, sponsored by, endorsed by, or in any way associated with Advanced Custom Fields (ACF), WP Engine, or WordPress.org. "ACF" and "Advanced Custom Fields" are registered trademarks of their respective owners.

== Installation ==

### Automatic Installation (Recommended)
1. In your WordPress admin dashboard, go to **Plugins > Add New Plugin**.
2. In the search bar, type `RepeaterKit`.
3. Locate **RepeaterKit - Repeater Fields for ACF** and click **Install Now**.
4. Once installed, click **Activate**.

### Manual Installation
1. Download `repeaterkit.zip` from WordPress.org.
2. In your WordPress admin, go to **Plugins > Add New Plugin > Upload Plugin**.
3. Choose the downloaded ZIP file and click **Install Now**.
4. Activate the plugin through the **Plugins** menu.

### Requirements
* WordPress 6.2 or higher
* PHP 7.4 or higher (fully compatible with PHP 8.0, 8.1, 8.2, 8.3+)
* **Advanced Custom Fields (Free)** 6.0+ or **Secure Custom Fields (SCF)**

== Frequently Asked Questions ==

= Does RepeaterKit require ACF Pro? =
No. RepeaterKit is specifically created to provide complete, robust repeater functionality using **ACF Free** or **Secure Custom Fields (SCF)**. You do not need an ACF Pro subscription.

= Does RepeaterKit work with Secure Custom Fields (SCF)? =
Yes! RepeaterKit offers 100% full parity with both ACF Free and Secure Custom Fields (SCF). It automatically detects whichever engine is active on your site.

= Why does RepeaterKit use a single-meta storage model? =
ACF Pro creates one postmeta record per subfield per row, plus an additional meta key tracking the row count. For repeaters with 5 subfields and 20 rows, that represents over 100 separate database queries and database rows for a single post! 

RepeaterKit stores all rows in a single structured JSON/serialized metadata record. This delivers dramatically faster database read/write speeds, keeps your database lean, and simplifies post exports.

= Can I use native get_field() to access rows? =
Yes. Standard `get_field( 'your_repeater' )` returns an associative array of all rows with subfield names and formatted values.

= What is the difference between have_rows() and repeaterkit_have_rows()? =
Native `have_rows()` is hardcoded in ACF core to query ACF Pro's multi-meta storage layout. To maintain high performance and prevent database collisions, RepeaterKit provides its own identical, optimized loop helper: `repeaterkit_have_rows()`, `repeaterkit_the_row()`, and `repeaterkit_the_sub_field()`.

= Are nested repeaters supported in version 1.0? =
Nested repeaters (a repeater placed inside another repeater) are planned for an upcoming release. Version 1.0 focuses on rock-solid stability, maximum compatibility, and subfield breadth for single-level repeaters.

= Can I reorder rows using drag and drop? =
Yes! Every row can be reordered using drag-and-drop handles. In addition, every row includes dedicated **Move Up**, **Move Down**, and **Duplicate Row** buttons for keyboard accessibility.

= Does RepeaterKit send any data to external servers? =
No. RepeaterKit collects zero telemetry, has no tracking pixels, makes zero external HTTP requests, and includes no advertisements or upsell notices. All code runs 100% locally on your WordPress server.

= What happens if I deactivate or delete RepeaterKit? =
Your saved post data remains completely safe in your database. If you uninstall RepeaterKit through the WordPress admin screen, its cleanup script removes only internal transients and settings - user content and postmeta are never deleted.

== Screenshots ==

1. Sub Fields builder in the ACF Field Group editor with drag-and-drop reordering, type selector, and layout options.
2. Expandable Subfield Options drawer for configuring Select/Radio/Checkbox choices, instructions, default values, and column widths.
3. RepeaterKit field in the Block Editor (Block layout) with Text, Select, Text Area, Color Picker, URL, and True/False subfields.
4. RepeaterKit Table layout in the Post Editor with one-click JSON Export/Import and row actions.
5. Live frontend output rendered using `repeaterkit_have_rows()`, `repeaterkit_the_row()`, and `repeaterkit_the_sub_field()`.

== Changelog ==

= 1.3.0 =
* Wired all per-type subfield options into runtime sanitization and frontend formatting: `maxlength` enforcement on Text/Textarea, `new_lines` (`wpautop`/`br`/raw) on Textarea, `return_format` (`value`/`label`/`array`) on Select/Checkbox/Radio, `return_format` on Date/Date-Time/Time Pickers, `wp_oembed_get()` with `width`/`height` on oEmbed, numeric casting on Range, and `rgba()`/`hsla()` validation on Color Picker with transparency enabled.
* Added an ACF Pro Repeater JSON Converter in `Tools -> RepeaterKit Migrator` to convert exported ACF Pro `"repeater"` field groups into RepeaterKit (`"repeaterkit_repeater"`) JSON or import them directly into ACF.

= 1.2.1 =
* Grouped Subfield Type selector into ACF categories (`Basic`, `Content`, `Choice`, `Advanced`) with `<optgroup>` headings.
* Refined Subfield Options drawer to show only ACF-accurate options per field type (removed `Default Value` from Image/File/Password/oEmbed/Pickers, moved `Table Width (%)` to a compact footer setting, and fixed input clipping).
* Added per-type ACF settings: Character Limit, Textarea Rows & New Lines, Choice Return Format & Layout, Image/File Library, Allowed File Types & Preview Size, WYSIWYG Tabs/Toolbar/Media Upload, oEmbed dimensions, Date/Time formats & Week Starts On, True/False Message & Stylized UI, and Color Picker transparency.

= 1.2.0 =
* Added Elementor Repeater Widget integration (`RepeaterKit Repeater` widget in Elementor).
* Added Bricks Builder Query Loop (`RepeaterKit Repeater`) and `{rpk_subfield:name}` dynamic data tag support.
* Added WP-CLI commands (`wp repeaterkit migrate` and `wp repeaterkit stats`) for large-site migrations.
* Added `wpml-config.xml` for WPML and Polylang multilingual compatibility.
* Added WordPress REST API `format_value_for_rest()` support.
* Replaced browser `prompt()` and `alert()` popups on Export/Import with an accessible inline modal dialog (Escape key, copy to clipboard, and one-click JSON/CSV file download).

= 1.1.0 =
* Added no-code `[repeaterkit]` Shortcode (`list`, `grid`, `table`, `accordion` layouts) with strict late escaping.
* Added native Gutenberg Block (`RepeaterKit Repeater`) for no-code display in Block Themes and Full Site Editing.
* Added per-row Subfield Conditional Logic (`==`, `!=`, `empty`, `!empty`) in the Subfield Options drawer.
* Added CSV Export & Import alongside JSON Export & Import (with spreadsheet formula-injection neutralization).
* Added Live Code Snippet Generator (`Get Code` button) in the Sub Fields builder for instant copy-paste PHP loops and shortcodes.
* Added Presentation settings for Start Rows Collapsed, Default Rows (New Posts), and Admin Pagination + Live Row Search.
* Added ACF Pro <-> RepeaterKit Migrator under Tools -> RepeaterKit Migrator (with Dry Run preview).
* Improved Secure Custom Fields (SCF) compatibility and fixed overlapping select dropdown carets in the Block Editor.

= 1.0.2 =
* Added WordPress 6.5+ `Requires Plugins: advanced-custom-fields` dependency header for native dependency checks.
* Fixed `+ Add Subfield` and `+ Add Row` button icon vertical alignment with label text.
* Refined Sub Fields table Actions column width and icon spacing.

= 1.0.1 =
* Fixed duplicate field settings tabs in ACF 6+ Field Group editor and restored default Layout selection.
* Redesigned Sub Fields builder table for full-width alignment, clean input sizing, and drag-and-drop reordering.
* Added expandable Subfield Options drawer for Choices (Select, Checkbox, Radio, Button Group), Instructions, Placeholder, Default Value, Column Width (%), Min/Max/Step, and Return Format.
* Added Duplicate Subfield button and live Collapsed Row Summary dropdown syncing.
* Improved Row layout in the post editor with left-aligned subfield labels and preserved select/textarea values on row duplication.

= 1.0.0 =
* Initial public release on WordPress.org.
* Integrated `repeaterkit_repeater` field type with Table, Block, and Row layouts.
* Visual Subfield Builder supporting 19+ subfield types.
* High-performance single-meta storage engine.
* Full keyboard and screen reader accessibility (WCAG 2.2 AA).
* Per-field JSON export and import tools.
* Public template loop API (`repeaterkit_have_rows`, `repeaterkit_the_row`, `repeaterkit_get_sub_field`, `repeaterkit_the_sub_field`, `repeaterkit_get_row_count`, `repeaterkit_get_row_index`, `repeaterkit_reset_rows`).
* Zero external network calls and 100% privacy compliance.

== Upgrade Notice ==

= 1.3.0 =
Completes runtime & frontend formatting parity for all per-type subfield settings (`new_lines`, `maxlength`, choice & date return formats, oEmbed dimensions, Color Picker opacity) and adds an ACF Pro Field Group JSON Converter under Tools -> RepeaterKit Migrator.

= 1.2.1 =
Refines the Sub Fields builder with grouped field types (`Basic`, `Content`, `Choice`, `Advanced`) and ACF-accurate per-type subfield options with zero clutter.

= 1.2.0 =
Adds Elementor Widget, Bricks Builder Query Loop, WP-CLI commands, WPML/Polylang config, REST API formatting, and an accessible inline Export/Import modal.

= 1.1.0 =
Major feature release: adds [repeaterkit] Shortcode, Gutenberg Repeater Block, Subfield Conditional Logic, CSV Export/Import, Live Code Generator, Admin Pagination & Search, and ACF Pro Migrator.

= 1.0.2 =
Adds WordPress native Plugin Dependency header (`Requires Plugins: advanced-custom-fields`) and polishes button icon alignment and Sub Fields Actions column spacing.

= 1.0.1 =
Major UI and usability update for the ACF 6+ Field Group editor: fixes duplicate settings, redesigns the Sub Fields builder, adds subfield Choices/options support, and improves Row layout.

= 1.0.0 =
Initial public release of RepeaterKit. Enjoy fast, accessible repeaters on ACF Free and Secure Custom Fields!
