# RepeaterKit — Compatibility Matrix (Final Verified Status)

**Plugin:** RepeaterKit – Repeater Fields for ACF  
**Version:** 1.0.0  
**Updated:** October 30, 2026 (Stages A–H Evidence Audit)  

---

## 1. Classification Definitions
- **Supported and tested:** Explicitly tested with saved raw execution evidence and automated tests.
- **Expected but untested:** Complies architecturally with underlying public APIs; syntax verified via PHPCS/PHPCompatibility, but dedicated version runtime not installed locally.
- **Unverified:** Not tested in current environment; left for external community matrix.
- **Unsupported:** Incompatible or explicitly disabled by design.

---

## 2. Environments & Platforms

### WordPress Core
| Version | Verified Status | Evidence & Notes |
|---|---|---|
| **WordPress 6.7.1 & 6.8-alpha** | **Supported and tested** | Both `site-acf` and `site-scf` run live on WordPress 6.7.1/6.8-alpha. See [`docs/evidence/environment.md`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/environment.md). |
| **WordPress 6.2 – 6.6** | **Expected but untested** | Complies with core meta APIs and hooks. PHPUnit tests verify compatibility with core `WP_UnitTestCase`. |
| **WordPress < 6.2** | **Unsupported** | Below minimum core requirement for ACF Free 6.8+ and RepeaterKit (`Requires at least: 6.2`). |

### PHP Versions
| Version | Verified Status | Evidence & Notes |
|---|---|---|
| **PHP 8.2 (8.2.12)** | **Supported and tested** | Active testbed CLI & Apache runtime. 45 PHPUnit tests and 15 Playwright E2E tests passing. |
| **PHP 7.4, 8.0, 8.1, 8.3, 8.4** | **Expected but untested** | Syntax validated via PHPCS `PHPCompatibilityWP` (testVersion: 7.4-8.4, 0 errors, 0 warnings). See [`docs/evidence/phpcs.txt`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/phpcs.txt). |
| **PHP < 7.4** | **Unsupported** | Strict typing (`declare(strict_types=1);`) and modern syntax require PHP ≥ 7.4. |

### ACF & Custom Fields Engines
| Plugin | Verified Status | Evidence & Notes |
|---|---|---|
| **ACF Free 6.8.10** | **Supported and tested** | Tested on `site-acf` (`http://127.0.0.1:8081`). Scenarios E1–E15 passing. Single-record storage verified. |
| **Secure Custom Fields (SCF) 6.9.7** | **Supported and tested** | Tested on `site-scf` (`http://127.0.0.1:8082`). Clean installation, activation, and Plugin Check verified. |
| **ACF Pro** | **Expected but untested** | Operates as an independent field type. Does not override ACF Pro's `repeater` or proprietary functions. |

### Editors & Contexts
| Environment | Verified Status | Evidence & Notes |
|---|---|---|
| **Classic Editor** | **Supported and tested** | Verified in E2–E8, E10. Table, Block, and Row layouts function with dynamic WYSIWYG and media modal. |
| **Block Editor (Gutenberg)** | **Supported and tested** | Verified in scenario E9 with live block editor saving. See [`docs/evidence/e2e/screenshots/post-editor-rendered.png`](file:///E:/wp-pluggin/wp-pluggin/repeaterkit/docs/evidence/e2e/screenshots/post-editor-rendered.png). |
| **Frontend Templates** | **Supported and tested** | Verified in scenario E13 (`rpk_have_rows()`, `rpk_the_row()`, `rpk_get_sub_field()`). |

### Themes & Browsers
| Environment | Verified Status | Evidence & Notes |
|---|---|---|
| **Twenty Twenty-Five** | **Supported and tested** | Verified with frontend template rendering in E13. |
| **Chromium (Desktop 1280px)** | **Supported and tested** | 15 Playwright E2E test runs with screenshots under `docs/evidence/e2e/screenshots/`. |
| **Mobile Viewport (375px)** | **Supported and tested** | Verified in scenario E14. Table stacked into responsive cards below 782px breakpoint. |
| **Elementor / Divi / Other Builders** | **Unverified** | Third-party visual builder preview contexts not included in local automated test matrix. |
| **WordPress Multisite** | **Unverified** | Multisite network activation not configured in local single-site testbed. |
