# PHASE 03 — FRONTEND & UI IMPLEMENTATION REPORT
## FOWNIX Brand Archive — YKTMVM WordPress Project

**Project:** `yktmvm` Custom WordPress Classic Theme + `yktmvm-core` Companion Plugin  
**Target Domain:** `https://mvmisf.com/`  
**Phase:** Phase 03 — Frontend & UI Implementation  
**Execution Status:** Complete (Static Implementation & Verification Complete — Runtime / Browser Testing Pending Live Staging Environment)  
**Next Gate:** Awaiting Project Owner Review & Explicit Approval Before Phase 04

---

## 1. Executive Summary

Phase 03 implements the complete Light Premium RTL frontend experience for the dedicated **FOWNIX Brand Archive** (`product_brand` taxonomy term slug `fownix`), together with the isolated **Single Vehicle Product Page Market Price** presentation component, strictly consuming the approved Phase 02 backend foundations without touching `yktmvm-core` business logic or disrupting any other brand archive, catalog view, or checkout workflow.

Key accomplishments:
- Delivered a narrow, loader-agnostic FOWNIX-only archive dispatch inside `woocommerce/archive-product.php` exclusively for `product_brand` term slug `fownix` (preserving `fownix-nev`, `mvm`, `xtrim`, `/cars/`, and `product_cat` untouched).
- Built the six-section FOWNIX archive (`template-parts/brand/fownix-archive.php`), dedicated FOWNIX vehicle card (`template-parts/brand/fownix-vehicle-card.php`), semantic zero-JS RTL FAQ disclosure section (`template-parts/brand/fownix-faq.php`), and scoped stylesheet (`assets/css/brand-archive.css`) conditionally enqueued solely on the `fownix` brand archive.
- Built the isolated Single Vehicle Product Page Market Price component (`template-parts/components/market-price.php`) and wired it cleanly into `woocommerce/single-product.php` with compact styles in `assets/css/pages.css`.
- Enforced zero fabrication: Section 03 (Sales Conditions) hides cleanly when unconfigured, Section 04 (Dealership Advantages) hides cleanly because no verified owner-approved dataset exists, and Section 05 (FAQ) hides cleanly when empty.

---

## 2. Reference Documentation & Source Code Alignment

| Reference Document | Status | Notes |
| --- | --- | --- |
| `PHASE-01-FINAL-AUDIT-REPORT-FOWNIX-BRAND-ARCHIVE.md` | Reviewed & Followed | Approved architecture, template isolation, zero-fabrication policy, and five-phase boundaries applied. |
| `PHASE-02-BACKEND-DATA-IMPLEMENTATION-REPORT.md` | Reviewed & Followed | All Phase 02 `CoreAdapter` DTO fields, `SettingsRepository` helpers, and status enums consumed directly. |
| `CURRENT-VISUAL-DESIGN-REPORT.md` | Reviewed & Followed | Light Premium palette (`#FAFBFC`, `#FFFFFF`, `#F1F5F9`, `#0F6CBD`, `#172536`, `#18A6C9`) and card hierarchy preserved. |
| `WORDPRESS_THEME_DESIGN_ENGINEERING_PLAYBOOK.md` | Reviewed & Followed | Classic PHP templates, native WooCommerce loop/pagination, conditional CSS enqueue, RTL-first layout. |
| `WORDPRESS-THEME-SECURITY-ENGINEERING-KNOWLEDGE-BASE.md` | Reviewed & Followed | Strict `ABSPATH` guards, `declare(strict_types=1)`, `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`, `sanitize_key`, `sanitize_html_class`. |
| `SEO-ENGINEERING-KNOWLEDGE-BASE.md` | Reviewed & Followed | Single `<h1>`, 3-step breadcrumbs matching `SeoCompatibility.php`, no duplicate `FAQPage` or `Product` schema, no duplicate queries, single LCP eager image. |
| `Farsi-Voice-Craft.md` | Missing (Previously Reported) | Absent from repository; not fabricated and did not block natural Persian UI copy. |

No conflicts were found between approved Phase 01/02 decisions and the current source code. Authoritative `assets/css/tokens.css`, `assets/css/base.css`, and `assets/css/components.css` were verified directly prior to finalizing all CSS selectors and tokens.

---

## 3. Scope Compliance & Boundary Verification

- **Strict Native WordPress Stack:** PHP 8+, Semantic HTML5, CSS3, native WordPress/WooCommerce template functions. Zero React, TypeScript, Tailwind CSS, jQuery additions, page builders, Node/npm build tools, preview files, or ZIP archives introduced.
- **Zero Modifications to `yktmvm-core`:** Phase 02 already exposed every required DTO field and read-only adapter method via `CoreAdapter`; `wp-plugin/yktmvm-core/` was left 100% untouched.
- **Protected Files Preserved Untouched:**
  - `wp-plugin/yktmvm-core/inc/Domain/Car/CarProductMeta.php`
  - `wp-plugin/yktmvm-core/inc/Admin/CarProductMetaBox.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Catalog/CatalogService.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Catalog/CatalogQueryController.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Request/RequestCheckoutEngine.php`
  - `wp-plugin/yktmvm-core/inc/Domain/WooCommerce/WooCommerceBusinessBridge.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Calculator/InstallmentCalculatorEngine.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Cart/CartEngine.php`
  - `wp-plugin/yktmvm-core/inc/Domain/Search/SearchEngine.php`
  - `template-parts/components/product-card.php`
  - `template-parts/components/featured-registration-card.php`
  - `inc/Integration/SeoCompatibility.php`
- **Phase 04 Hard Stop:** No Phase 04 work was started.

---

## 4. Template Routing & Exclusive FOWNIX Isolation

### Architectural Decision: Narrow Early Dispatch in `woocommerce/archive-product.php`
In this codebase, `product_brand` is registered externally (WooCommerce Brands or companion extension) and `woocommerce/archive-product.php` is already confirmed as the active brand archive template. Rather than guessing between `taxonomy-product_brand.php` vs `taxonomy-product-brand.php` without a live WordPress template-loader runtime, an exact early guard was added at the top of `woocommerce/archive-product.php`:

```php
if (function_exists('is_tax') && is_tax('product_brand', 'fownix')) {
    $fownixQueriedTerm = get_queried_object();
    if (
        $fownixQueriedTerm instanceof \WP_Term
        && $fownixQueriedTerm->taxonomy === 'product_brand'
        && $fownixQueriedTerm->slug === 'fownix'
    ) {
        get_template_part('template-parts/brand/fownix-archive', null, [
            'term' => $fownixQueriedTerm,
        ]);
        return;
    }
}
```

### Isolation Guarantees
- `product_brand` slug `fownix` → renders dedicated `template-parts/brand/fownix-archive.php` + loads `assets/css/brand-archive.css`.
- `fownix-nev`, `mvm`, `xtrim`, other `product_brand` terms, `product_cat` archives, and `/cars/` (main shop archive) → execute the existing `woocommerce/archive-product.php` path and `assets/css/catalog.css` completely unchanged.
- **Staging Caveat:** If a third-party brand extension overrides `template_include` prior to `woocommerce/archive-product.php`, that behavior must be verified during live staging testing.

---

## 5. Six-Section FOWNIX Brand Archive Structure

Implemented in `template-parts/brand/fownix-archive.php` in exact required order:

| Section | Order & Anchor | Data Source | Behavior When Empty / Unconfigured |
| --- | --- | --- | --- |
| **Section 01 — Brand Hero / Introduction** | Top | Breadcrumbs (`خانه ← خودروها ← فونیکس`), single `<h1>`, `brand_archive.fownix_hero_intro` (fallback: `$term->description`, then factual 1-line intro), `brand_archive.fownix_hero_image_url` (fallback: term `thumbnail_id`) | Collapses cleanly to a single-column editorial hero (`.yktmvm-fownix-hero__grid--single`) with zero broken or placeholder images. Anchor button `#fownix-vehicles`; secondary Sales Conditions link renders only when configured. |
| **Section 02 — Vehicle Catalog** | `#fownix-vehicles` | Native WooCommerce main `WP_Query` loop + `the_posts_pagination()` + `CoreAdapter::getCatalogPaginationQueryArgs()` + `template-parts/brand/fownix-vehicle-card.php` | Renders clean accessible empty state (`role="status"`) linking to full `/cars/` catalog. Zero duplicate `WP_Query` or `wc_get_products()` calls. |
| **Section 03 — Sales Conditions** | Below catalog | `CoreAdapter::getSalesConditionsPageUrl()` (strictly validated published WP `page`) | **Completely hidden** (outputs zero HTML) when unconfigured, deleted, or unpublished. Never falls back to `/cars/`, request page, or guessed URLs. |
| **Section 04 — Dealership Advantages** | Below Sales Conditions | `apply_filters('yktmvm_fownix_verified_advantages', [])` (validated non-empty `title` + `description`) | **Completely hidden by default** (zero markup, zero empty space, zero fabricated claims/guarantees/statistics) because no verified owner-approved advantages dataset exists yet. |
| **Section 05 — FAQ** | Below Advantages | `brand_archive.fownix_faq_items` rendered via `template-parts/brand/fownix-faq.php` (page 1 only to avoid paginated duplication) | **Completely hidden** (outputs zero HTML) when empty or containing incomplete pairs. Uses native semantic `<details>` / `<summary>` with zero JS and zero duplicate `FAQPage` JSON-LD. |
| **Section 06 — Final CTA** | Bottom | `CoreAdapter::getRequestPageUrl()` + `CoreAdapter::resolveThemePageUrl('pages.contact_id', 'page-templates/template-contact.php', '/contact/')` | Clean Light Premium action band linking strictly to existing unified Request Page and Contact Page; zero new forms, zero new CPTs, zero invented phone/address data. |

---

## 6. Dedicated FOWNIX Vehicle Card Specification

Implemented in `template-parts/brand/fownix-vehicle-card.php`:
- **Vehicle Image:** Uses `wp_get_attachment_image($imageId, 'yktmvm-vehicle-card', ...)` inside a `16:10` container with single-LCP `eager` / `fetchpriority="high"` discipline (only assigned to the first card image if no hero image already claimed LCP) and accessible fallback when no thumbnail exists.
- **Title & Secondary Name:** Persian product title (`$productObj->get_name()`) inside semantic `<h3>` linked to the PDP. Secondary name (`_yktmvm_car_other_name` via DTO `other_name`) renders only when non-empty and case-insensitively distinct from the title; applies `dir="ltr"` + `.yktmvm-ltr-inline` only when purely Latin (contains `[A-Za-z]` and no Arabic/Persian script), otherwise `dir="auto"`.
- **Independent Availability Badge:** Strictly driven by DTO `availability_status` (`available` → `عرضه فعال`, `discontinued` → `توقف تولید`, `unknown` → `وضعیت عرضه نامشخص`) with distinct SVG icon + Persian text label (never color alone) and WCAG AA contrast tokens. Never inferred from WooCommerce `_stock_status` or `_yktmvm_car_registration_open`.
- **Dynamic Configured Technical Specifications:** Resolves product specifications from Phase 02 DTO `specifications` matched against `SettingsRepository::getConfiguredBrandArchiveSpecs()` (respecting `specs_enabled`, admin ordering, custom labels, and `max_card_specs`). Skips empty attributes and omits the `<dl>` container completely when no displayable specs exist.
- **Independent Official Dealer Price Area:**
  1. `price_status === 'valid'` AND `price_is_displayable === true` AND `!price_integrity_error` → displays formatted WooCommerce native dealer price (`$productObj->get_price_html()`).
  2. `price_status === 'not_announced'` → displays `قیمت اعلام نشده`.
  3. `price_status === 'not_updated'` → displays `قیمت به‌روزرسانی نشده`.
  4. `price_status === 'valid'` with `price_integrity_error === true` or empty native price → **never displays invalid/zero price, never substitutes Market Price, and never silently converts to `not_announced`**; renders explicit non-price safe fallback `قیمت در حال بررسی و به‌روزرسانی`.
- **Strict Market Price Exclusion:** `_yktmvm_car_market_price` / `market_price` / `has_market_price` is never accessed or rendered on archive cards.
- **Discontinued Presentation Rule:**
  - `مشاهده خودرو` is always visible and links to the single vehicle PDP.
  - When `availability_status === 'discontinued'`, the `درخواست` CTA is **completely omitted from the DOM** and `.yktmvm-fownix-card__actions--single` expands `مشاهده خودرو` cleanly to full width with zero empty CTA slot or layout gap.
  - When not discontinued, `درخواست` preserves the exact native WooCommerce unified request workflow (`add_to_cart_url()` for purchasable in-stock simple products, permalink otherwise) without touching `WooCommerceBusinessBridge` or `RequestCheckoutEngine`.

---

## 7. Single Vehicle Product Page — Market Price Implementation

Implemented via isolated component `template-parts/components/market-price.php` and rendered inside `woocommerce/single-product.php` directly below the existing `.yktmvm-pdp__price` / `.yktmvm-pdp__inquiry` block:
- Reads `_yktmvm_car_market_price` strictly through Phase 02 `CoreAdapter::getProductCatalogData($productId, $product)`.
- Strict display guard: renders **only** when `has_market_price === true`, `market_price !== ''`, `is_numeric($market_price)`, and `(float) $market_price > 0`. Outputs **zero HTML** when empty or unset.
- Formats currency via native WooCommerce `wc_price((float) $marketPrice)` (escaped with `wp_kses_post()`, with safe `number_format_i18n()` fallback).
- Clearly labeled `قیمت بازار` with subtle clarifying note (`قیمت تخمینی بازار آزاد (اطلاع‌رسانی و مجزا از قیمت رسمی نمایندگی)`), visually separated from `.yktmvm-pdp__price` via `.yktmvm-pdp-market-price` in `assets/css/pages.css`.
- Never replaces an unavailable official dealer price and never alters WooCommerce native pricing, cart, checkout, or installment calculator logic.

---

## 8. Scoped CSS & Conditional Asset Loading

- **New Stylesheet:** `assets/css/brand-archive.css` (scoped exclusively under `.yktmvm-fownix-*` classes).
- **Token Compliance:** Verified programmatically against all 57 tokens in `assets/css/tokens.css` (100% token compliance, zero undefined variables).
- **Conditional Enqueue (`inc/Core/AssetManager.php`):**
  - Added private helper `isFownixBrandArchiveContext()` validating both `is_tax('product_brand', 'fownix')` and `$queried instanceof \WP_Term && $queried->taxonomy === 'product_brand' && $queried->slug === 'fownix'`.
  - Enqueues `yktmvm-brand-archive` (`assets/css/brand-archive.css`, dep `['yktmvm-components']`) **exclusively** on the `fownix` brand archive (and omits unused `catalog.css` on that route).
  - `/cars/`, `fownix-nev`, `mvm`, `xtrim`, `product_cat`, homepage, PDP, and blog never load `brand-archive.css`.
- **PDP Market Price CSS:** Compact `.yktmvm-pdp-market-price*` rules appended to `assets/css/pages.css` right beside `.yktmvm-pdp__inquiry` so PDPs remain self-contained without loading `brand-archive.css`.
- **Zero New JavaScript Files:** FAQ accordion uses native HTML5 `<details>` / `<summary>`, preserving optimal Core Web Vitals and zero JS payload growth.

---

## 9. Complete File Inventory

### New Files Created (5 Production Files + 1 Phase Report)

| File | Technical Justification |
| --- | --- |
| `template-parts/brand/fownix-archive.php` | Six-section FOWNIX brand archive presentation template preserving native WooCommerce loop, pagination, and zero-fabrication guards. |
| `template-parts/brand/fownix-vehicle-card.php` | Dedicated FOWNIX vehicle card implementing independent availability, independent official dealer price rules, dynamic configured specs, strict Market Price exclusion, and discontinued CTA hiding. |
| `template-parts/brand/fownix-faq.php` | Semantic zero-JS `<details>` / `<summary>` FAQ section for configured `fownix_faq_items`. |
| `template-parts/components/market-price.php` | Isolated reusable Single Vehicle Product Page Market Price component (`قیمت بازار`). |
| `assets/css/brand-archive.css` | Scoped Light Premium RTL stylesheet for the FOWNIX brand archive using `tokens.css` variables. |
| `PHASE-03-FRONTEND-UI-IMPLEMENTATION-REPORT.md` | Required formal Phase 03 engineering deliverable report. |

### Existing Files Modified (4 Theme Files Only)

| File | Summary of Minimal Surgical Change |
| --- | --- |
| `woocommerce/archive-product.php` | Added strict `product_brand` slug `fownix` early dispatch to `template-parts/brand/fownix-archive.php` right after `ABSPATH` guard; zero changes to existing catalog code below. |
| `woocommerce/single-product.php` | Added `ComponentRenderer::render('market-price', ...)` directly below existing price/inquiry block; zero other PDP modifications. |
| `assets/css/pages.css` | Added `.yktmvm-pdp-market-price*` styles beside `.yktmvm-pdp__inquiry`. |
| `inc/Core/AssetManager.php` | Added `isFownixBrandArchiveContext()` and conditional enqueue for `yktmvm-brand-archive`. |

---

## 10. Security & Escaping Audit

- Every PHP file begins with `declare(strict_types=1);` and `if (! defined('ABSPATH')) { exit; }`.
- All plain text outputs escaped via `esc_html()` / `esc_html_e()`.
- All HTML attributes and ARIA labels escaped via `esc_attr()` / `esc_attr_e()`, dynamic slugs via `sanitize_key()` + `sanitize_html_class()`.
- All URLs escaped via `esc_url()`, with configured external/manual Hero Image URLs also validated via `CoreAdapter::sanitizeSafeUrl()`.
- Formatted WooCommerce price HTML (`get_price_html()`, `wc_price()`) and term description HTML passed through `wp_kses_post()`.
- FAQ answers and Hero intro text escaped with `esc_html()` prior to `wpautop()` to prevent raw HTML injection.
- No direct `$_GET`/`$_POST` reads, no raw SQL queries, no unescaped echoes.

---

## 11. SEO & Structured Data Hygiene Verification

- **Single `<h1>`:** Strictly one `<h1>` (`#yktmvm-fownix-page-title`) on `fownix-archive.php`; all section titles use `<h2>`, vehicle card titles use `<h3>`.
- **Breadcrumbs Parity:** Visible 3-step breadcrumb (`خانه ← خودروها ← فونیکس`) matches `SeoCompatibility.php` `BreadcrumbList` output.
- **No Duplicate Schema:** Neither `fownix-archive.php` nor `fownix-faq.php` emits `FAQPage`, `Product`, or `Offer` JSON-LD; `SeoCompatibility.php` remains single owner (and untouched).
- **Pagination Hygiene:** Uses native `the_posts_pagination()` preserving main `WP_Query` pagination and clean URLs; FAQ and optional verified advantages render only on page 1 (`! $isPaged`) to prevent content duplication across `/page/2/`+.
- **LCP Optimization:** Exactly one above-the-fold visual (hero image if present, otherwise first vehicle card with an image) receives `loading="eager"`, `decoding="sync"`, and `fetchpriority="high"`; all subsequent card images use `loading="lazy"` and `decoding="async"`.

---

## 12. Accessibility & RTL Compliance Audit

- **Semantic Landmarks & Headings:** `<section aria-labelledby="...">`, `<header>`, `<article>`, `<dl>`/`<dt>`/`<dd>`, `<nav aria-label="...">`, `<details>`/`<summary>`, `role="status"` on counts/empty states.
- **Non-Color Status Indicators:** Every availability badge pairs a distinct SVG icon (`check`, `minus`, `alert-circle`) with explicit Persian text (`عرضه فعال`, `توقف تولید`, `وضعیت عرضه نامشخص`) and WCAG AA semantic color tokens (`--yktmvm-success`, `--yktmvm-warning`, `--yktmvm-ink-muted-strong`).
- **Keyboard & Focus:** Native `<a>` and `<summary>` interactive controls with visible `:focus-visible` outlines (`2px solid var(--yktmvm-primary)`).
- **Descriptive Accessible Names:** Card action links carry vehicle-specific `aria-label` attributes (`درخواست — {نام خودرو}`, `مشاهده خودرو {نام خودرو}`) to avoid duplicate ambiguous link names for screen readers.
- **RTL & Bidi Handling:** Full RTL spacing/alignment; Latin-only secondary names receive `dir="ltr"` + `.yktmvm-ltr-inline`, mixed/Persian values use `dir="auto"`.
- **Reduced Motion:** `@media (prefers-reduced-motion: reduce)` disables hover transforms and transitions in `brand-archive.css`.

---

## 13. Responsive Design Verification (Static CSS Review)

Breakpoints aligned with `assets/css/pages.css` and `assets/css/catalog.css`:
- **Desktop (`> 1024px`):** Two-column hero (`1.12fr / 0.88fr`), 3-column vehicle card grid, horizontal Sales Conditions and Final CTA bands, 2-column card CTA row (full-width single CTA for discontinued vehicles).
- **Tablet (`<= 1024px`):** Single-column stacked hero, 2-column vehicle card grid (`repeat(2, minmax(0, 1fr))`).
- **Small Tablet (`<= 768px`):** Stacked Sales Conditions and Final CTA bands with full-width action containers.
- **Mobile (`<= 560px`):** Single-column vehicle card grid (`1fr`), stacked card actions, full-width primary/secondary buttons, compact card padding (`--yktmvm-space-4`).

*(Visual inspection in real browsers at 360px / 768px / 1024px / 1440px remains `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` until deployed to staging.)*

---

## 14. Verification & Testing Matrix

### Environment Tool Availability (Verified Directly)
- `php` CLI: **UNAVAILABLE** in this container (`which php` returned non-zero).
- `wp` CLI / WordPress Runtime / WooCommerce Database / Browser Engine: **UNAVAILABLE** in this container.
- `python3`: **AVAILABLE** — used for automated static PHP lexer, CSS token/brace validation, shared class verification, and contract assertions.

### Explicit Check Results

| Check ID | Verification Item | Method | Status |
| --- | --- | --- | --- |
| V-01 | PHP opening tags, `declare(strict_types=1)`, `ABSPATH` guards, balanced delimiters/strings/comments across all 7 touched PHP files | Python static lexer script | **PASS** |
| V-02 | CSS brace balance & 100% token resolution against `assets/css/tokens.css` (57 tokens) across `brand-archive.css` and `pages.css` | Python static CSS validator | **PASS** (caught & fixed undefined `--yktmvm-duration-slow` and redundant `.yktmvm-section--bg`) |
| V-03 | Shared theme CSS class availability in loaded stylesheets (without requiring `catalog.css` on FOWNIX archive) | Python static class validator | **PASS** (caught & fixed `.yktmvm-btn--outline` → `.yktmvm-btn--ghost`) |
| V-04 | Contract check: Market Price excluded from archive card & archive template; present only in `market-price.php` on `single-product.php` | Static code scan | **PASS** |
| V-05 | Contract check: Zero duplicate `WP_Query` / `wc_get_products()` in `fownix-archive.php` | Static code scan | **PASS** |
| V-06 | Contract check: Discontinued CTA hiding + single-button layout modifier | Static code scan | **PASS** |
| V-07 | Contract check: Zero `FAQPage` JSON-LD emitted; Section 04 hidden by default with zero fabricated claims | Static code scan | **PASS** |
| V-08 | `php -l` syntax lint across PHP files | PHP CLI | **NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE** |
| V-09 | Live WordPress rendering of `/brand/fownix/`, `/brand/fownix-nev/`, `/brand/mvm/`, `/brand/xtrim/`, `/cars/`, and single vehicle PDPs | Live WP + WooCommerce Runtime | **NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE** |
| V-10 | End-to-end WooCommerce `درخواست` add-to-cart redirect & unified request checkout flow | Live WP + WooCommerce Runtime | **NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE** |
| V-11 | Visual RTL layout, responsive breakpoints (360px/768px/1024px/1440px), keyboard focus, and contrast inspection in real browsers | Browser QA | **NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE** |

---

## 15. Known Limitations, Edge Cases & Staging Verification Checklist

1. **No Live WordPress/PHP Runtime Here:** All PHP execution (`php -l`), WooCommerce template-loader routing, live `product_brand` taxonomy resolution, and browser visual checks must be executed on the staging WordPress site.
2. **Third-Party Brand Plugin `template_include` Priority:** If the installed brand plugin overrides `template_include` before WooCommerce's `archive-product.php`, staging QA should confirm that `woocommerce/archive-product.php` is invoked for `/brand/fownix/` (if not, a thin taxonomy wrapper matching the live plugin's slug convention can be added in Phase 04/05).
3. **Section 04 (Dealership Advantages):** Intentionally hidden until the project owner supplies verified, approved dealership advantage copy (either via the `yktmvm_fownix_verified_advantages` filter or an explicitly authorized Theme Settings addition).
4. **Live Staging QA Scenarios to Test Upon Deployment:**
   - `/brand/fownix/` renders the six-section archive with configured Hero, Specs, Sales Conditions (when page set), and FAQ (when entries set), and loads `brand-archive.css`.
   - `/brand/fownix/` hides Section 03 when Sales Conditions page is unset/draft, hides Section 04, and hides Section 05 when FAQ is empty.
   - Vehicle card matrix on `/brand/fownix/`:
     - `available` + `valid` (positive WC price) → shows `عرضه فعال`, official dealer price, both `درخواست` and `مشاهده خودرو`.
     - `available` + `not_announced` → shows `قیمت اعلام نشده`, no Market Price.
     - `available` + `not_updated` → shows `قیمت به‌روزرسانی نشده`, no Market Price.
     - `available` + `valid` with missing/zero WC price (integrity error) → shows `قیمت در حال بررسی و به‌روزرسانی` (never `0`, never Market Price, never `قیمت اعلام نشده`).
     - `discontinued` → shows `توقف تولید`, hides `درخواست` completely, shows full-width `مشاهده خودرو` with zero gap.
   - Single Vehicle PDP (`woocommerce/single-product.php`):
     - Product with positive `_yktmvm_car_market_price` → shows visually distinct `قیمت بازار` block formatted via `wc_price()`, while official dealer price and request form remain unchanged.
     - Product with empty `_yktmvm_car_market_price` → renders zero Market Price markup.
   - Non-FOWNIX regression check: `/cars/`, `/brand/fownix-nev/`, `/brand/mvm/`, `/brand/xtrim/`, and `product_cat` remain 100% unchanged and do not enqueue `brand-archive.css`.

---

## 16. Regression Protection Summary

- Existing general catalog archive (`/cars/`), featured registration cards, catalog filters, other brand archives (`fownix-nev`, `mvm`, `xtrim`), and category archives run the exact pre-existing `woocommerce/archive-product.php` path.
- Existing reusable `template-parts/components/product-card.php` was not modified.
- `WooCommerceBusinessBridge`, `RequestCheckoutEngine`, `InstallmentCalculatorEngine`, `CartEngine`, `SearchEngine`, and `SeoCompatibility` were not modified.
- Zero database writes, schema migrations, or option mutations occurred during Phase 03.

---

## 17. Readiness Assessment for Phase 04

Phase 03 frontend templates, components, conditional asset loading, and scoped styles are code-complete and statically verified. Upon project owner review and live staging validation (confirming template loader dispatch, visual polish, and card state matrix), the project is ready to proceed to **Phase 04** once explicitly authorized.

---

## 18. Phase 03 Sign-Off & Hard Stop

- **Phase 03 Status:** Completed (code & static verification).
- **Phase 04 Status:** Not started — awaiting explicit project owner approval.
