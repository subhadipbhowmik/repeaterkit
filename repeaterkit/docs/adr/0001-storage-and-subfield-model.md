# ADR 0001: Storage and Subfield Model

**Status:** Accepted  
**Date:** 2026-10-29  
**Deciders:** Senior WordPress Plugin Engineer / Architect  

---

## 1. Context

ACF Pro's native repeater stores subfield values by splitting every row and every column into individual rows in the `wp_postmeta` table (e.g. `repeater_0_title`, `repeater_0_image`, `_repeater_0_title`, `repeater` count). Furthermore, ACF Pro creates individual `wp_posts` entries for every subfield definition.

For **RepeaterKit**, which adds repeater functionality to ACF Free and Secure Custom Fields (SCF), using a discrete multi-row meta model introduces severe issues:
1. **Database Bloat:** A 50-row repeater with 6 subfields generates over 300 meta entries per post, degrading query performance and bloating backups.
2. **Orphaned Metadata:** Removing a row often leaves behind old meta keys unless complex garbage collection runs during every save.
3. **`max_input_vars` Exhaustion:** Submitting hundreds of individual field inputs triggers PHP's `max_input_vars` limit (standard default 1,000), silently truncating user data.
4. **Legal & Architectural Independence:** Proprietary ACF Pro internal storage patterns must not be imitated. A clean, independent, open storage architecture is required.

---

## 2. Decision

We choose the **Single-Meta Structured Model**:
1. **Subfield Definitions:** Embedded directly inside the repeater field's own configuration array (`$field['sub_fields']`). Subfield settings export and import seamlessly within standard ACF Field Group JSON files without needing separate field post entities.
2. **Row Value Storage:** Saved as a single structured array under the repeater field's meta key:
   ```php
   [
       [
           '_rpk_id'   => 'r_1a2b3c4d',
           'title'     => 'First Feature',
           'icon'      => 45,
           'is_active' => 1
       ],
       [
           '_rpk_id'   => 'r_5e6f7g8h',
           'title'     => 'Second Feature',
           'icon'      => 72,
           'is_active' => 0
       ]
   ]
   ```
3. **Row Ordering:** The numeric array sequence strictly represents the display order.
4. **Row Identity (`_rpk_id`):** An opaque alphanumeric token (e.g. `r_` + 8 random hex chars) used strictly for DOM tracking and input name stability. Never used for security decisions.
5. **Form Input Naming:**
   ```html
   <input name="acf[field_repeater_key][row_id][field_subfield_key]" ... />
   ```
   This standard ACF naming hierarchy allows ACF's native form processor to deliver rows in `$_POST['acf'][$repeater_key]` directly to `update_value()`.
6. **Data Recovery & Resilience:**
   - Malformed or corrupt strings safely decode or fallback to an empty array (`[]`) without fatal PHP errors.
   - Any unknown subfield keys present in existing storage are preserved on read, preventing accidental data loss if a subfield is temporarily unregistered.
7. **Template API:**
   - Standard ACF `get_field('repeater_name')` returns the fully formatted array of rows.
   - Dedicated namespaced template loop functions are provided: `rpk_have_rows()`, `rpk_the_row()`, `rpk_get_sub_field()`, `rpk_the_sub_field()`, `rpk_get_rows()`, and `rpk_get_row_count()`.

---

## 3. Consequences & Trade-offs

### Positive
- **Instant Save & Load:** 1 database row read, 1 database row written per repeater field.
- **Zero Orphaned Meta:** Deleting rows instantly removes all data for those rows.
- **Portability:** Exporting posts via WordPress XML / WXR or duplicating posts preserves all repeater data seamlessly.
- **Security:** Strict server-side type sanitization across all subfields prior to database write.

### Negative & Mitigations
- *Negative:* Native ACF Pro `have_rows()` and `get_sub_field()` cannot parse this single-meta format directly.
- *Mitigation:* We ship our own clean, high-performance, namespaced `rpk_*` template functions, fully documented in the developer guide. Furthermore, `get_field( 'repeater_name' )` works out-of-the-box in all themes and templates.
