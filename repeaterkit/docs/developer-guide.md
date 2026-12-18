# RepeaterKit — Developer Guide & Public API Reference

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  

---

## 1. Public Template Functions

RepeaterKit provides a dedicated, namespaced, conflict-free template loop API. All functions are prefixed with `rpk_` to avoid collisions with WordPress core or other custom field extensions.

### `rpk_have_rows( string $field, $post_id = false ) : bool`
Checks if the specified repeater field contains rows and initializes or advances the internal loop.

### `rpk_the_row() : void`
Advances the loop pointer to the next row and sets up current row context.

### `rpk_get_sub_field( string $name, $default = null ) : mixed`
Returns the raw formatted value of a subfield for the current row. Does not print to screen. The caller is responsible for escaping appropriate to the rendering context.

### `rpk_the_sub_field( string $name, string $escape = 'html' ) : void`
Echoes the subfield value with automatic contextual escaping.
* `$escape = 'html'` (default): Escaped with `esc_html()`.
* `$escape = 'attr'`: Escaped with `esc_attr()`.
* `$escape = 'url'`: Escaped with `esc_url()`.
* `$escape = 'wysiwyg'`: Sanitized with `wp_kses_post()`.
* `$escape = 'raw'`: Unescaped raw output (use with care).

### `rpk_get_rows( string $field, $post_id = false, array $args = [] ) : array`
Returns an array of all formatted rows directly. Ideal for custom formatting, REST APIs, or passing data to React/Vue components.

### `rpk_get_row_count( string $field, $post_id = false ) : int`
Returns the total number of rows.

### `rpk_get_row_index() : int`
Returns the 1-based index of the currently active row in the loop.

---

## 2. Practical Code Examples

### Example 1: FAQ Accordion
```php
<?php if ( rpk_have_rows( 'faq_items' ) ) : ?>
    <section class="faq-accordion" aria-label="<?php esc_attr_e( 'Frequently Asked Questions', 'my-theme' ); ?>">
        <h2><?php esc_html_e( 'Frequently Asked Questions', 'my-theme' ); ?></h2>
        <?php while ( rpk_have_rows( 'faq_items' ) ) : rpk_the_row(); ?>
            <details class="faq-item">
                <summary class="faq-question">
                    <strong><?php rpk_the_sub_field( 'question', 'html' ); ?></strong>
                </summary>
                <div class="faq-answer">
                    <?php rpk_the_sub_field( 'answer', 'wysiwyg' ); ?>
                </div>
            </details>
        <?php endwhile; ?>
    </section>
<?php endif; ?>
```

### Example 2: Team Member Grid with Images
```php
<?php if ( rpk_have_rows( 'team_members' ) ) : ?>
    <div class="team-grid">
        <?php while ( rpk_have_rows( 'team_members' ) ) : rpk_the_row(); 
            $photo = rpk_get_sub_field( 'photo' ); // Returns attachment array or ID
            $photo_id = is_array( $photo ) ? $photo['ID'] : (int) $photo;
        ?>
            <div class="team-card">
                <?php if ( $photo_id ) : ?>
                    <div class="team-photo">
                        <?php echo wp_get_attachment_image( $photo_id, 'medium', false, array( 'class' => 'team-avatar' ) ); ?>
                    </div>
                <?php endif; ?>
                <h3 class="team-name"><?php rpk_the_sub_field( 'full_name' ); ?></h3>
                <span class="team-role"><?php rpk_the_sub_field( 'job_title' ); ?></span>
                <p class="team-bio"><?php rpk_the_sub_field( 'short_bio' ); ?></p>
            </div>
        <?php endwhile; ?>
    </div>
<?php endif; ?>
```

### Example 3: Testimonials Slider / List
```php
<?php 
$testimonials = rpk_get_rows( 'testimonials' );
if ( ! empty( $testimonials ) ) : 
?>
    <div class="testimonials-slider">
        <?php foreach ( $testimonials as $item ) : ?>
            <blockquote class="testimonial-slide">
                <p class="testimonial-quote">"<?php echo esc_html( $item['quote'] ); ?>"</p>
                <cite class="testimonial-author">
                    &mdash; <?php echo esc_html( $item['client_name'] ); ?>,
                    <span><?php echo esc_html( $item['company'] ); ?></span>
                </cite>
            </blockquote>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
```

---

## 3. Registering Fields in PHP via `acf_add_local_field_group`

RepeaterKit fully supports local PHP field group declarations:

```php
add_action( 'acf/init', function() {
    acf_add_local_field_group( array(
        'key'      => 'group_product_specs',
        'title'    => 'Product Specifications',
        'fields'   => array(
            array(
                'key'          => 'field_specs_repeater',
                'label'        => 'Specifications',
                'name'         => 'specifications',
                'type'         => 'repeaterkit_repeater',
                'layout'       => 'table',
                'min'          => 1,
                'max'          => 20,
                'button_label' => 'Add Specification',
                'sub_fields'   => array(
                    array(
                        'key'      => 'field_spec_label',
                        'label'    => 'Feature / Spec',
                        'name'     => 'label',
                        'type'     => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key'      => 'field_spec_val',
                        'label'    => 'Value',
                        'name'     => 'value',
                        'type'     => 'text',
                        'required' => 1,
                    ),
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param'    => 'post_type',
                    'operator' => '==',
                    'value'    => 'post',
                ),
            ),
        ),
    ) );
} );
```

---

## 4. Action & Filter Hooks

| Hook | Type | Description |
|---|---|---|
| `repeaterkit/save_rows` | Filter | Filter sanitized rows array prior to meta saving. Parameters: `$rows`, `$post_id`, `$field`. |
| `repeaterkit/format_rows` | Filter | Filter formatted rows returned by `format_value()` and `rpk_get_rows()`. Parameters: `$formatted`, `$post_id`, `$field`. |
| `repeaterkit/supported_subfield_types` | Filter | Register custom subfield types supported by RepeaterKit. Parameters: `$types` array. |
