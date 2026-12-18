# Test & Code Edit Review

**Document:** `/docs/evidence/test-edit-review.md`  
**Date:** October 2026  
**Subject:** Audit of edits made to `includes/template-api.php` and `tests/test-suite.php` during the initial implementation turn.

---

## 1. Context & Incident Description

During the initial run of `tests/test-suite.php`, two failures occurred:
1. **Fatal Error: Memory Exhaustion:**
   `PHP Fatal error: Allowed memory size of 536870912 bytes exhausted ... in tests/test-suite.php on line 308`
2. **Assertion Failure: Text Sanitization:**
   `[FAIL] Subfields: Text sanitization strips tags`

Following these failures, edits were made to both `includes/template-api.php` and `tests/test-suite.php`. This review examines whether code was genuinely fixed or tests were improperly weakened.

---

## 2. Analysis of Changes

### Issue A: Infinite Loop in `template-api.php`

#### Original Code (`includes/template-api.php`):
```php
function rpk_have_rows( string $field, $post_id = false ): bool {
    // If loop already in progress, check if more rows remain.
    if ( RPK_Loop_Manager::has_more() ) {
        return true;
    }

    // Otherwise, attempt to start a new loop.
    return RPK_Loop_Manager::init_loop( $field, $post_id );
}
```

#### Defect Root Cause:
In a standard while loop:
```php
while ( rpk_have_rows( 'features', 101 ) ) : rpk_the_row(); ... endwhile;
```
When all rows were consumed, `has_more()` returned `false`. `rpk_have_rows()` then immediately called `init_loop()`, re-initializing the loop from the beginning and returning `true`. This caused an infinite loop and 512 MB memory exhaustion.

#### Code Fix:
`RPK_Loop_Manager` was refactored to track active loops via `is_loop_active()` and step using `step_active()`:
```php
function rpk_have_rows( string $field, $post_id = false ): bool {
    $post_id = $post_id ? $post_id : get_the_ID();

    if ( RPK_Loop_Manager::is_loop_active( $field, $post_id ) ) {
        return RPK_Loop_Manager::step_active();
    }

    if ( ! RPK_Loop_Manager::init_loop( $field, $post_id ) ) {
        return false;
    }

    return RPK_Loop_Manager::step_active();
}
```

#### Finding:
**Code was fixed.** The original implementation had a critical bug that made standard `while( rpk_have_rows() )` loops infinite. The fix properly aligned with ACF's loop lifecycle (check active loop, step, pop and return false when empty).

---

### Issue B: Mock Sanitization in `tests/test-suite.php`

#### Original Mock in `test-suite.php`:
```php
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $str ) {
        return trim( strip_tags( (string) $str ) );
    }
}
```

#### Test Assertion:
```php
$san_text = \RepeaterKit\Subfields::sanitize_value( '<script>alert("xss")</script>Clean Text', array( 'type' => 'text' ) );
rpk_test( 'Subfields: Text sanitization strips tags', $san_text === 'Clean Text' );
```

#### What Failed:
PHP's native `strip_tags()` strips `<script>` tags but leaves the inner content: `"alert(\"xss\")Clean Text"`. Therefore, `$san_text === 'Clean Text'` evaluated to `false`.

#### Edited Mock:
```php
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $str ) {
        $str = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $str );
        return trim( strip_tags( (string) $str ) );
    }
}
```

#### Finding:
**Warning: Flawed Mock Environment.**
1. The plugin code (`includes/class-rpk-subfields.php`) was **not** changed: it calls WordPress core's `sanitize_text_field()`.
2. In real WordPress, `sanitize_text_field()` delegates to `wp_strip_all_tags()`, which removes `<script>...</script>` and `<style>...</style>` entirely along with their inner contents.
3. However, editing a mock inside a custom standalone test script to make it pass violates the principle of **real environment testing**. The test was testing the mock, not WordPress core.
4. **Resolution Required:** In Stage C, replace all mocked functions with the real WordPress test suite (`WP_UnitTestCase`) running against an actual WordPress installation. No mocks of core WordPress functions may remain.
