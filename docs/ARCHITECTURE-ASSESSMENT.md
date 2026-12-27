# FOWNIX 501 (`yktmvm`) — Architectural Assessment & Modular Refactoring Report

**Project:** FOWNIX 501 — Isfahan Dealership Digital Platform  
**Theme Package:** `yktmvm` (`قالب اختصاصی نمایندگی فونیکس` — `wp-theme/yktmvm/`)  
**Companion Plugin Package:** `yktmvm-core` (`هسته اختصاصی نمایندگی فونیکس ۵۰۱` — `wp-plugin/yktmvm-core/`)  
**Author:** محمد فرخوند (`https://farrokhvand.ir`)

---

## 1. Architectural Assessment (Before vs. After Refactoring)

### Identified Structural Gaps in Prior Single-Theme Architecture
1. **Business Logic Coupled to Active Theme (§7 / §26):** Domain engines (`CartEngine`, `RequestCheckoutEngine`, `SearchEngine`, `AccountEngine`), Iranian Mod-11 National ID & Request Type validators, `SecurityGuard`, WooCommerce operational hooks (`WooCommerceBridge`), AJAX/POST handlers (`AjaxController`), and `[yktmvm_request_checkout]` were embedded inside `wp-theme/yktmvm/inc/`. Switching themes would immediately disable order meta boxes, request checkout processing, «درخواست» button/redirect rules, and Persian search.
2. **Mixed Operational & Visual Settings (§19):** Operational settings (`request.*`, `search.min_chars`, `search.debounce_ms`, `search.results_per_page`, `account.*`, `dealership.*`, `contact.*`) were stored and managed alongside visual theme tokens in `yktmvm_theme_settings`.
3. **Global Gutenberg Block CSS Dequeue (§13):** `AssetManager` dequeued `wp-block-library` globally across all frontend views, stripping native block styling on editorial blog posts (`single.php`) and standard content pages (`page.php`).
4. **No-JS Validation Recovery Gap (§14):** Non-JS POST validation errors redirected with query parameters only and did not preserve the customer's selected «نوع درخواست» or inline field-level error messages.
5. **Shortcode Coupled to Theme Template:** `[yktmvm_request_checkout]` relied solely on the active theme's `template-parts/request/unified-checkout.php` with no self-contained plugin fallback view.

### Final Hybrid Modular Architecture (Refactored)
- **Companion Plugin (`wp-plugin/yktmvm-core/`, namespace `YktmvmCore\`):** Owns 100% of theme-independent business logic, domain engines, validation, security, HPOS compatibility, WooCommerce operational hooks, AJAX/POST endpoints, operational settings (`yktmvm_core_settings`), and `[yktmvm_request_checkout]` (with `locate_template()` theme override + self-contained fallback template/CSS/JS).
- **Classic Theme (`wp-theme/yktmvm/`, namespace `Yktmvm\`):** Owns 100% of presentation — visual design system, RTL templates, reusable UI components (`ComponentRenderer`), selective Gutenberg editorial styling, live CSS design tokens (`TokenCssGenerator`), visual settings (`yktmvm_theme_settings`), and a thin graceful-degradation `CoreAdapter`.

---

## 2. Strict Module Ownership Matrix

| Responsibility | Owner | Package / Location | Survives Theme Switch? |
| --- | --- | --- | --- |
| Request Type (`ثبت نام`, `سرویس`, `خرید و فروش`, `طرح جایگزینی`) & Mod-11 National ID Validation | Companion Plugin | `yktmvm-core/inc/Domain/Validation/` | **YES** |
| Security Guard (CSRF Nonce, Rate Limiting, Honeypot, Non-PII No-JS Flash State) | Companion Plugin | `yktmvm-core/inc/Domain/Security/SecurityGuard.php` | **YES** |
| Cart, Unified Request Checkout, Persian Search & Customer Account Engines | Companion Plugin | `yktmvm-core/inc/Domain/{Cart,Request,Search,Account}/` | **YES** |
| WooCommerce «درخواست» Label, Auto-Redirect, HPOS Meta Box, Order Column & Emails | Companion Plugin | `yktmvm-core/inc/Integration/WooCommerceBusinessBridge.php` | **YES** |
| AJAX & No-JS POST Endpoints (6 routes) | Companion Plugin | `yktmvm-core/inc/Integration/AjaxController.php` | **YES** |
| `[yktmvm_request_checkout]` Shortcode + Fallback Template/CSS/JS | Companion Plugin | `yktmvm-core/inc/Shortcodes/RequestCheckoutShortcode.php` | **YES** |
| Operational Settings (`request`, `search` engine, `account`, `dealership`, `contact`) | Companion Plugin | `yktmvm-core/inc/Settings/` (`yktmvm_core_settings`) | **YES** |
| Visual Settings (`branding`, `colors`, `homepage`, `mobile_bar`, `pages`, `performance`, `seo`) | Theme | `yktmvm/inc/Admin/` (`yktmvm_theme_settings`) | Theme-scoped |
| Design Tokens, Modular CSS, Local Vazirmatn WOFF2 & UI Controllers | Theme | `yktmvm/assets/` & `yktmvm/inc/Core/AssetManager.php` | Theme-scoped |
| Classic Templates, WooCommerce Visual Overrides & `ComponentRenderer` | Theme | `yktmvm/{*.php,page-templates,template-parts,woocommerce}` | Theme-scoped |
| Graceful-Degradation Bridge (`CoreAdapter`) | Theme | `yktmvm/inc/Integration/CoreAdapter.php` | Zero fatals if plugin off |

---

## 3. Selective Gutenberg Support Strategy (§13)

| Page / Template Context | Gutenberg `wp-block-library` CSS | Rationale |
| --- | --- | --- |
| Blog Posts (`single.php` — `is_singular('post')`) | **ENABLED** (+ `.yktmvm-prose` RTL block styles) | Full editorial publishing with native quotes, tables, figures, and separators. |
| Standard Editorial Pages (`page.php` — `is_page()` excluding front/app templates) | **ENABLED** (+ `wp-block-styles` & `align-wide`) | Allows dealership staff to author informational pages comfortably in WordPress. |
| Homepage (`front-page.php`), Shop/PDP (`woocommerce/*`), Request Checkout, Account, Custom Page Templates | **DEQUEUED** (configurable) | Zero unused block stylesheet overhead; classic deterministic storefront layout. |

---

## 4. Zero-Data-Loss Migration & Graceful Degradation

- **Non-Destructive Settings Migration:** On plugin activation (or first read), `CoreSettingsRepository::maybeMigrateFromLegacyThemeOption()` copies operational groups (`request`, `search`, `account`, `dealership`, `contact`) from `yktmvm_theme_settings` into `yktmvm_core_settings` without deleting legacy data.
- **No-JS Flash State Privacy:** On non-JS POST validation errors, `SecurityGuard::storeNoJsFlashState()` stores only `full_name`, `phone`, `request_type`, `message`, and `field_errors` in a 120-second single-use transient — **strictly excluding `yktmvm_national_id`** from both URLs and transients.
- **Plugin Deactivation Resilience:** All theme templates talk to `yktmvm-core` exclusively through `yktmvm_core_adapter()`. If `yktmvm-core` is deactivated, the theme renders zero fatal errors, displays a clear admin notice, and shows a helpful notice on the request page template.
- **Theme Switch Resilience:** If the active theme is switched to Twenty Twenty-Four/Five, `yktmvm-core` automatically falls back from `locate_template('template-parts/request/unified-checkout.php')` to `wp-plugin/yktmvm-core/templates/request-checkout-fallback.php` + minimal fallback CSS/JS while preserving all WooCommerce hooks, HPOS metadata, and validation rules.

---

## 5. Compatibility Risks & Honest Verification Scope

### Known Risks to Validate in Live WordPress Staging
- **Caching Plugins (WP Rocket / LiteSpeed / Redis):** Exclude the Request Checkout page and `admin-ajax.php` endpoints (`yktmvm_*`) from full-page caching so WooCommerce sessions, nonces, and cart counts stay live.
- **Custom Checkout/Cart Plugins:** Avoid enabling third-party WooCommerce Block Checkout or custom cart redirect plugins simultaneously with `yktmvm-core` auto-redirect.
- **SEO Plugins:** Verified statically to yield automatically when Yoast, Rank Math, SEOPress, or AIOSEO constants are defined.

### Verification Boundary (Honest Status)
- **Static & Structural Verification (`PASS`):** Verified PHP `strict_types` + `ABSPATH` guards across both packages, zero deleted-class references in theme, zero HTML inside plugin `inc/Domain/`, balanced CSS braces, JS syntax (`node --check`), exact 4 Request Types + Mod-11 LTR National ID rules in both theme and plugin fallback, zero cross-project leakage, zero external CDN dependencies, and valid installable ZIP archives (`yktmvm-1.0.0.zip` and `yktmvm-core-1.0.0.zip`).
- **Live Runtime Verification (`NOT TESTED` in this container):** WordPress/WooCommerce PHP runtime execution, HPOS database reads/writes, live AJAX/POST submission, theme-switch browser testing, and responsive viewport rendering require a live WordPress + WooCommerce environment.
