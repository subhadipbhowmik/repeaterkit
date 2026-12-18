# RepeaterKit — Product Roadmap

**Current Release:** 1.0.0  
**Status:** Production Ready  

---

## Milestone 1.0.0 — Foundation & Accessibility (Current Release)
- [x] Canonical field type `repeaterkit_repeater` supporting Table, Block, and Row layouts.
- [x] Embedded subfield builder within ACF Field Group editor.
- [x] Single-meta structured storage model with zero database orphan records.
- [x] Full WCAG 2.2 Level AA accessibility compliance and keyboard reordering.
- [x] 19 supported subfield types (Text, Textarea, Number, Email, URL, True/False, Select, Checkbox, Radio, Color Picker, Date Picker, Image, File, WYSIWYG, Time, Date-Time, Range, Button Group, Link).
- [x] Per-field JSON export and import with nonce and capability protection.
- [x] Conflict-free public template loop API (`rpk_*`).
- [x] Zero telemetry, 100% private.

---

## Milestone 1.1.0 — Advanced Subfields & Relational Data
- [ ] **Relationship & Post Object Subfields:** Enable dynamic Select2 AJAX querying within dynamically appended rows.
- [ ] **Taxonomy Term Subfields:** Select multiple taxonomy terms per row.
- [ ] **CSV Import & Export:** Streamlined CSV tabular data import/export with RFC 4180 parsing.
- [ ] **Subfield Width Presets:** Quick column width sliders (25%, 33%, 50%, 100%) in subfield builder.

---

## Milestone 1.2.0 — Enterprise & High-Volume Optimization
- [ ] **Single-JSON Form Submission Mode:** Optional submission mode bundling rows into a single JSON payload to completely bypass PHP `max_input_vars` limitations for forms with 100+ rows.
- [ ] **Lazy WYSIWYG Mounting:** Postpone TinyMCE iframe instantiation until row expansion, improving load time for 50+ rows.

---

## Milestone 2.0.0 — Nested Repeaters & Ecosystem Integrations
- [ ] **Nested Repeaters:** Support repeaters inside repeaters, backed by a dedicated schema ADR and hierarchical JSON traversal engine.
- [ ] **Elementor Dynamic Tags Integration:** Direct loop binding in Elementor Pro Loop Grids.
- [ ] **WP-CLI Commands:** Bulk row data inspection and schema verification tools.
