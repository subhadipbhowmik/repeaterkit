# Contributing to RepeaterKit

Thank you for your interest in contributing to RepeaterKit! We welcome bug reports, feature discussions, documentation improvements, and pull requests.

---

## Code of Conduct
This project is governed by our [Code of Conduct](CODE_OF_CONDUCT.md). By participating, you are expected to uphold this code.

---

## Development Standards & Principles

1. **WordPress Coding Standards:** All PHP code must adhere to WordPress-Core, WordPress-Extra, and WordPress-Docs standards.
2. **Namespace & Prefixes:**
   - PHP Namespace: `RepeaterKit\`
   - Function prefix: `rpk_`
   - Constants prefix: `RPK_`
   - Action/Filter hook prefix: `repeaterkit/`
   - CSS class prefix: `.rpk-` (BEM convention)
   - JS / data attribute prefix: `rpk` / `data-rpk-`
3. **Accessibility:** All UI controls must be WCAG 2.2 AA compliant and fully operable via keyboard.
4. **Data Integrity:** Never implement features that risk silent truncation or loss of user metadata.
5. **No Telemetry:** We strictly refuse any analytics, telemetry, remote pings, or upsells.

---

## Running Tests

### PHP Test Suite
```bash
php tests/test-suite.php
```

### JavaScript UI Tests
```bash
node --test tests/test-field-ui.js
```

### Code Style Linting
```bash
composer run lint
```
