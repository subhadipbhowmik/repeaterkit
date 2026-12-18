# RepeaterKit — System Architecture

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  
**Architectural Pattern:** Component-Based Extension on ACF Field Type Framework  

---

## 1. High-Level System Architecture

RepeaterKit is structured into distinct, decoupled components with clear single responsibilities:

```mermaid
graph TD
    WP[WordPress Core] --> ACF[ACF Free / SCF Engine]
    ACF --> RPK_P[RepeaterKit Plugin Bootstrap]
    RPK_P --> RPK_F[RepeaterKit_Field: acf_field subclass]
    
    RPK_F --> SCH[Schema & Normalization Model]
    RPK_F --> STO[Storage & Meta Engine]
    RPK_F --> SUB[Subfield Type Adapters]
    RPK_F --> ASS[Asset Manager]
    
    STO --> DBM[(wp_postmeta: Single Structured Row)]
    ASS --> UI[Admin UI: Table / Block / Row Controller]
    
    THEME[Theme / Template] --> API[Public Template API: rpk_*]
    API --> STO
```

---

## 2. Core Subsystems

### 2.1 Schema & Subfield Definition (`Schema`)
- Subfield definitions reside directly within the repeater's own configuration array (`$field['sub_fields']`).
- Eliminates the need for creating separate `acf-field` posts in `wp_posts`.
- Full compatibility with ACF Field Group JSON export/import and PHP registrations (`acf_add_local_field_group`).

### 2.2 Storage & Data Persistence Engine (`Storage`)
- **Single-Meta Model:** Rows are stored as a single structured array under the repeater's field name in `wp_postmeta`.
- **Row ID Token:** Every row receives a lightweight identifier (`_rpk_id = 'r_xxxxxxxx'`) ensuring stable DOM keys and input names across moves and re-sorts.
- **Resilience:** Unserialization strictly enforces `['allowed_classes' => false]` to prevent PHP Object Injection. Corrupt or malformed strings gracefully recover to an empty array without crashing the WordPress admin.

### 2.3 Form Processor & Input Naming Hierarchy
To work seamlessly with ACF's form processing pipeline, subfields are rendered using nested name attributes:
```html
<input name="acf[field_repeater_key][r_1a2b3c4d][field_subfield_key]" ... />
```
When submitted, WordPress and ACF parse this structure into `$_POST['acf'][$repeater_key]`, passing an associative array of rows directly to `RepeaterKit_Field::update_value()`.

### 2.4 Client-Side Controller (`rpk-field.js`)
- Registered via `acf.registerFieldType(RepeaterKitField)` extending `acf.Field`.
- **Dynamic DOM Generation:** Rows are cloned client-side from an HTML5 `<template>`.
- **Lifecycle Integration:** Newly appended rows trigger `acf.doAction('append', $newRow)` to initialize child ACF field instances (color pickers, date pickers, select2, etc.).
- **Sortable & TinyMCE Protection:** Reordering fires `acf.doAction('unmount', $row)` on drag start and `acf.doAction('remount', $row)` on drop, preventing iframe destruction in WYSIWYG editors.
- **Accessibility:** Live DOM announcements dispatched through `wp.a11y.speak()` for assistive technologies.

### 2.5 Template Loop Engine (`RPK_Loop_Manager` & `template-api.php`)
- Implements a stack-based loop state manager supporting standard while-loops (`rpk_have_rows()`, `rpk_the_row()`).
- Automatically pops and cleans up memory when the loop terminates.
- Contextual output escaping (`rpk_the_sub_field`) prevents XSS vulnerabilities in custom themes.
