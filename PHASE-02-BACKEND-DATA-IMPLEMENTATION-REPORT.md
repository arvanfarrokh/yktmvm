# PHASE 02 — BACKEND & DATA IMPLEMENTATION REPORT
## FOWNIX Brand Archive — YKTMVM WordPress Project

**Project:** `yktmvm` Theme + `yktmvm-core` Companion Plugin  
**Completed Phase:** Phase 02 — Backend & Data Implementation  
**Next Phase:** Phase 03 — Frontend & UI Implementation (**NOT STARTED — Awaiting Explicit Owner Approval**)  
**Reference Verification Note:** `Farsi-Voice-Craft.md` does not exist in this repository and was not fabricated. All other referenced architecture, security, SEO, and visual design documents and actual source files were verified directly.

---

## 1. Executive Summary

Phase 02 backend and data foundations for the **FOWNIX Brand Archive** have been implemented strictly inside the established `yktmvm-core` business-logic layer and `yktmvm` backend adapter/settings layer, with zero frontend UI changes, zero template modifications, and zero modifications to existing WooCommerce checkout, installment calculator, or request workflows.

All three approved product-level metadata fields (`_yktmvm_car_availability_status`, `_yktmvm_car_price_status`, and `_yktmvm_car_market_price`), secure product metabox controls with data-integrity diagnostics, presentation-independent dynamic WooCommerce attribute extraction (supporting both global `pa_*` and custom per-product attributes), backward-compatible `CatalogService` DTO extensions, read-only `CoreAdapter` pass-throughs, and Theme Settings backend configuration (dynamic spec visibility/ordering, validated Sales Conditions page reference, hero fallback, and empty-by-default FAQ structure) are now in place.

---

## 2. Implementation Status

| Deliverable | Status | Notes |
| --- | --- | --- |
| 1. Vehicle Availability Status metadata (`_yktmvm_car_availability_status`) | **Implemented** | Strict enum (`available`, `discontinued`, `unknown`), safe `unknown` fallback, decoupled from WC stock |
| 2. Independent Price Status metadata (`_yktmvm_car_price_status`) + Integrity Evaluator | **Implemented** | Strict enum (`valid`, `not_announced`, `not_updated`), safe `not_updated` fallback, zero `_price > 0` inference, explicit integrity diagnostics |
| 3. Independent Market Price metadata (`_yktmvm_car_market_price`) | **Implemented** | Isolated non-negative numeric parser/storage, clearable when empty, excluded from WC price/cart/calculator |
| 4. Secure product administration controls (`CarProductMetaBox`) | **Implemented** | Nonce, capability, enum/numeric validation, inline & transient admin integrity warnings; all 7 legacy fields preserved |
| 5. Dynamic WooCommerce product attribute extraction (`CatalogService`) | **Implemented** | Native WC APIs (`wc_get_attribute_taxonomies`, `$product->get_attributes`, `wc_get_product_terms`); global + custom support; zero hardcoded slugs |
| 6. `CatalogService` DTO integration | **Implemented** | Strictly additive, backward-compatible extension of `getProductCatalogData()` |
| 7. Read-only `CoreAdapter` integration | **Implemented** | Thin pass-throughs with safe fallbacks when `yktmvm-core` is inactive |
| 8. Theme Settings backend (`SettingsSchema`, `SettingsRepository`, `AdminPage`) | **Implemented** | Dynamic spec selection/ordering, validated published Sales Conditions page selector (no fallback URLs), empty hero/FAQ defaults |
| 9. Static verification & structural checks | **Executed (PASS)** | PHP/WP/WC live runtime tests are `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |
| 10. Formal Phase 02 implementation report | **Delivered** | This document (`PHASE-02-BACKEND-DATA-IMPLEMENTATION-REPORT.md`) |

---

## 3. Architecture Changes

All Phase 02 changes preserve the exact repository ownership boundaries:

- **`yktmvm-core` (`YktmvmCore\`):** Owns all new product metadata constants, strict whitelists, Persian labels, non-negative Market Price parsing, native WooCommerce price integrity diagnostics, product metabox rendering/persistence, dynamic global & custom WooCommerce attribute extraction, and the extended read-only catalog DTO.
- **`yktmvm` (`Yktmvm\`):** Owns only the read-only `CoreAdapter` pass-through boundary and the presentation-level Theme Settings backend (`SettingsSchema`, `SettingsRepository`, `AdminPage`) storing spec display visibility/ordering, the Sales Conditions page ID reference, and optional FOWNIX hero/FAQ settings.
- **WooCommerce Core:** Continues exclusively owning `product`, `_price`, `_regular_price`, `_sale_price`, `_stock_status`, native product attributes, cart, and orders.
- **Zero prohibited additions:** No CPTs, no taxonomies, no duplicate product models, no duplicate spec meta keys, no frontend templates/CSS/JS, no React/TS/Tailwind/jQuery/build tools, and no production ZIP packages were introduced.

---

## 4. Complete List of Modified Files

### Modified Existing Files (7)

| File Path | Package | Responsibility of Changes |
| --- | --- | --- |
| `wp-plugin/yktmvm-core/inc/Domain/Car/CarProductMeta.php` | `yktmvm-core` | Added `_yktmvm_car_availability_status`, `_yktmvm_car_price_status`, and `_yktmvm_car_market_price` constants, strict enum whitelists, canonical Persian label maps, non-negative numeric parser (`parseMarketPriceInput()`), `evaluateNativePriceIntegrity()`, typed getters, and additive `getAll()` / `save()` persistence while preserving all 7 existing `_yktmvm_car_*` fields. |
| `wp-plugin/yktmvm-core/inc/Admin/CarProductMetaBox.php` | `yktmvm-core` | Extended the existing `yktmvm_car_product_meta` metabox with controls for Availability Status, Price Status (with inline integrity alert), and Market Price; enforced nonce, `edit_post` capability, strict enum/numeric rejection, custom-attribute cache invalidation, and transient-backed admin validation/integrity notices (`renderAdminNotices()`). |
| `wp-plugin/yktmvm-core/inc/Domain/Catalog/CatalogService.php` | `yktmvm-core` | Added `CUSTOM_ATTR_CACHE_KEY`, status option accessors, `buildCustomAttributeKey()`, `getRegisteredGlobalAttributes()`, `getDiscoveredCustomAttributes()`, `getAvailableSpecificationAttributes()`, presentation-independent `getProductSpecifications()`, and backward-compatible additive DTO extensions in `getProductCatalogData()`. |
| `inc/Integration/CoreAdapter.php` | `yktmvm` | Updated `getProductCatalogData()` pass-through and plugin-inactive fallback array; added read-only pass-through methods `getProductSpecifications()`, `getAvailableSpecificationAttributes()`, `getAvailableAvailabilityStatuses()`, `getAvailablePriceStatuses()`, and `getSalesConditionsPageUrl()`. |
| `inc/Admin/SettingsSchema.php` | `yktmvm` | Bumped schema version to `1.2.0`; added `pages.sales_conditions_id` (published page validation) and `brand_archive` defaults (`specs_enabled`, `max_card_specs`, `spec_attributes`, `fownix_hero_image_url`, `fownix_hero_intro`, `fownix_faq_items` — all factual content empty by default) with strict sanitization helpers (`sanitizeAttributeKey()`, `sanitizePublishedPageId()`, `sanitizeSpecAttributes()`, `sanitizeFaqItems()`). |
| `inc/Admin/SettingsRepository.php` | `yktmvm` | Added read-only helpers `getSalesConditionsPageUrl()` (returns `''` when unset/deleted/unpublished — zero fallbacks) and `getConfiguredBrandArchiveSpecs()` (returns ordered enabled spec entries bounded by `max_card_specs`). |
| `inc/Admin/AdminPage.php` | `yktmvm` | Added the `آرشیو برند فونیکس` (`brand_archive`) backend settings tab, registered `specs_enabled` in `$tabCheckboxes` and normalized array payloads in `handleSave()`, added the Sales Conditions page selector (with explicit hide-when-unset semantics), rendered the dynamic global/custom WooCommerce attribute visibility & ordering table, hero fallback fields, and empty-by-default FAQ rows. |

### New Report File (1)

| File Path | Responsibility |
| --- | --- |
| `PHASE-02-BACKEND-DATA-IMPLEMENTATION-REPORT.md` | Formal Phase 02 implementation deliverable documenting backend changes, security, static checks, and honest verification status. |

---

## 5. New Metadata Definitions and Defaults

### 5.1 Vehicle Availability Status (`_yktmvm_car_availability_status`)

| Stored Value | Canonical Persian Label | Semantics |
| --- | --- | --- |
| `available` | `عرضه فعال` | Active dealership offering (NOT physical warehouse stock or WC `instock`) |
| `discontinued` | `توقف تولید` | Discontinued model |
| `unknown` | `وضعیت عرضه نامشخص` | Default safe fallback for missing, unset, malformed, or unsupported values |

- **Strict Independence:** Completely decoupled from WooCommerce `_stock_status`, `_yktmvm_car_registration_open`, price, and purchasability.

### 5.2 Independent Price Status (`_yktmvm_car_price_status`)

| Stored Value | Canonical Persian Label | Semantics |
| --- | --- | --- |
| `valid` | `قیمت معتبر` | Explicitly verified by an authorized product editor |
| `not_announced` | `قیمت اعلام نشده` | Official dealer price explicitly marked unannounced |
| `not_updated` | `قیمت به‌روزرسانی نشده` | Default safe non-valid fallback for missing, unset, malformed, or legacy products |

- **Zero Auto-Validation Rule:** Never inferred as `valid` from WooCommerce `_price > 0`.
- **Data-Integrity Rule:** When `price_status === 'valid'` but native WooCommerce price is missing, zero, non-numeric, or non-finite:
  - The editor's stored status (`valid`) is **not** silently mutated or converted to `not_announced`.
  - `evaluateNativePriceIntegrity()` sets `is_displayable = false`, `has_integrity_error = true`, and emits explicit code `valid_status_missing_price` or `valid_status_invalid_price` plus a Persian administrative diagnostic message.

### 5.3 Independent Market Price (`_yktmvm_car_market_price`)

- **Default / Unset:** `''` (empty string; `has_market_price = false`).
- **Storage:** Normalized non-negative numeric string (e.g., `'2450000000'` or `'2450.50'`), supporting empty submission to delete the post meta cleanly.
- **Strict Isolation:** Never written to `_price`, `_regular_price`, or `_sale_price`; never read by `InstallmentCalculatorEngine`, cart totals, order totals, or purchasability logic.

### 5.4 Legacy Metadata Preserved Untouched
All 7 pre-existing keys remain completely unchanged: `_yktmvm_car_other_name`, `_yktmvm_car_sales_desc`, `_yktmvm_car_installment`, `_yktmvm_car_catalog_link`, `_yktmvm_car_purchase_plans`, `_yktmvm_car_registration_open`, and `_yktmvm_car_sales_type`.

---

## 6. Validation and Sanitization Details

- **Enum Validation (`CarProductMeta`):** `isValidAvailabilityStatus()` and `isValidPriceStatus()` validate scalar inputs via `sanitize_key()` + strict `in_array(..., true)` against private canonical constant lists (`ALLOWED_AVAILABILITY_VALUES`, `ALLOWED_PRICE_STATUS_VALUES`). Invalid values submitted to `save()` are rejected without overwriting existing valid metadata.
- **Market Price Normalization (`CarProductMeta::parseMarketPriceInput()`):**
  - Converts Persian (`۰–۹`) and Arabic (`٠–٩`) digits to ASCII via `PersianNormalizer::toAsciiDigits()`.
  - Strips spaces, ASCII commas `,`, and Persian thousands separators (`٬`), and converts Persian decimal separator (`٫`) to `.`.
  - Enforces strict regex `/^\d+(?:\.\d+)?$/` (rejecting negative numbers, letters, multiple decimal points, and malformed tokens).
  - Normalizes leading integer zeros while preserving exact fractional precision as a numeric string (avoiding float precision loss on large Iranian currency figures).
  - Returns `['valid' => true, 'value' => '']` for empty input so editors can clear the field safely, and `['valid' => false, 'value' => '']` for malformed input so invalid writes are rejected.
- **Theme Settings Validation (`SettingsSchema`):**
  - `sanitizePublishedPageId()` validates positive numeric page IDs against `get_post_type($id) === 'page'` and `get_post_status($id) === 'publish'`, returning `0` for invalid, trashed, deleted, or unpublished pages.
  - `sanitizeAttributeKey()` strictly enforces `/^(?:pa_|custom:)[a-z0-9_%-]+$/` (max 190 chars), supporting both ASCII and percent-encoded Persian UTF-8 slugs while blocking untrusted characters.
  - `sanitizeSpecAttributes()` deduplicates by key, clamps `order` to `0..999`, sanitizes `custom_label` via `sanitize_text_field()`, caps rows at 50, and sorts deterministically by `order ASC` with original sequence tiebreaking.
  - `sanitizeFaqItems()` strips incomplete rows (missing question or answer), sanitizes text fields, and caps at 20 items.

---

## 7. Product Metabox Implementation

`wp-plugin/yktmvm-core/inc/Admin/CarProductMetaBox.php`:

- Reuses the existing `yktmvm_car_product_meta` metabox (`اطلاعات تکمیلی خودرو`) on `post_type = product`.
- Registered `save_post_product` at priority `20` (running after WooCommerce's core product meta save) and `admin_notices` for post-redirect validation/integrity diagnostics.
- Added controls with clear Persian labels and explanatory descriptions:
  1. **وضعیت عرضه خودرو** (`#yktmvm_car_availability_status`) — clarifies independence from physical stock.
  2. **وضعیت قیمت نمایندگی** (`#yktmvm_car_price_status`) — clarifies manual verification requirement, plus an inline `notice notice-warning inline` diagnostic alert whenever `evaluateNativePriceIntegrity()['has_integrity_error']` is `true`.
  3. **قیمت بازار** (`#yktmvm_car_market_price`, `dir="ltr"`, `inputmode="decimal"`, currency symbol label when WooCommerce is active) — clarifies isolation from dealer price, cart, and installment calculator.
- Enforces `wp_verify_nonce()`, `DOING_AUTOSAVE`, `wp_is_post_revision()`, `wp_is_post_autosave()`, `get_post_type($postId) === 'product'`, `current_user_can('edit_post', $postId)`, and `wp_unslash()`.
- Invalid enum or malformed Market Price submissions are rejected (not written) and reported to the editor via user-and-post-scoped 60-second transients.
- Preserves `_yktmvm_car_other_name` label (`نام دیگر محصول`) without assuming it stores English names.

---

## 8. CatalogService Attribute Extraction Design

`wp-plugin/yktmvm-core/inc/Domain/Catalog/CatalogService.php`:

- **Native WooCommerce APIs Only:** Uses `wc_get_attribute_taxonomies()`, `wc_attribute_taxonomy_name()`, `wc_get_products()`, `$product->get_attributes()`, `$attribute->is_taxonomy()`, `wc_get_product_terms()`, `$attribute->get_options()`, and `wc_attribute_label()`. Zero direct SQL queries and zero manual `unserialize()` of `_product_attributes`.
- **Global & Custom Attribute Support:**
  - Global attributes (`$attribute->is_taxonomy() === true`) use canonical taxonomy key (`pa_*`) and resolve term names via `wc_get_product_terms()`.
  - Custom per-product attributes (`$attribute->is_taxonomy() === false`) generate a deterministic canonical key via `buildCustomAttributeKey($rawName)` (`'custom:' . sanitize_title($rawName)`) and resolve options via `$attribute->get_options()`.
- **Normalization & Safety:** Deduplicates attributes by canonical key, strips tags/whitespace, deduplicates values, skips empty attributes, guards non-`WC_Product_Attribute` legacy entries, and orders strictly by WooCommerce native `position`.
- **Presentation Independence:** Never filters attributes by theme settings, never chooses FOWNIX card order, and emits zero HTML.
- **Admin Discovery Helper:** `getAvailableSpecificationAttributes(true)` merges registered global attributes with bounded (up to 100 published products), 5-minute transient-cached discovered custom attributes (`CUSTOM_ATTR_CACHE_KEY`), invalidated automatically on product metabox save.

---

## 9. DTO Changes

`CatalogService::getProductCatalogData(int $productId, ?\WC_Product $product = null): array`:

- **100% Backward Compatible:** Optional second parameter `?\WC_Product $product = null` preserves all existing single-argument callers (`product-card.php`, `featured-registration-card.php`) while allowing callers with an existing `WC_Product` instance to avoid redundant lookups.
- **Preserved Existing Keys:** `brand`, `sales_types`, `sales_type_slugs`, `registration_open`, `other_name`.
- **Added Keys:**
  - `product_id` (`int`)
  - `availability_status` (`string`: `'available'` | `'discontinued'` | `'unknown'`)
  - `availability_label` (`string`)
  - `price_status` (`string`: `'valid'` | `'not_announced'` | `'not_updated'`)
  - `price_status_label` (`string`)
  - `native_price` (`?string`: valid positive native WC numeric price or `null`)
  - `price_is_displayable` (`bool`: `true` strictly iff `price_status === 'valid'` AND valid positive native WC price)
  - `price_integrity_error` (`bool`)
  - `price_integrity_code` (`string`)
  - `price_integrity_message` (`string`)
  - `market_price` (`string`: normalized non-negative numeric string or `''`)
  - `has_market_price` (`bool`)
  - `specifications` (`array<int, array{key, slug, label, values, display_value, source, is_taxonomy, is_visible, position}>`)

---

## 10. CoreAdapter Changes

`inc/Integration/CoreAdapter.php`:

- Updated `getProductCatalogData(int $productId, ?\WC_Product $product = null)` to delegate safely with `method_exists()` guards and return an aligned safe fallback array (`availability_status => 'unknown'`, `price_status => 'not_updated'`, `price_is_displayable => false`, `specifications => []`) when `yktmvm-core` is inactive.
- Added thin read-only pass-through methods (zero duplicated business logic, zero DB writes):
  - `getProductSpecifications(int|\WC_Product $productOrId): array`
  - `getAvailableSpecificationAttributes(bool $includeDiscoveredCustom = true): array`
  - `getAvailableAvailabilityStatuses(): array`
  - `getAvailablePriceStatuses(): array`
  - `getSalesConditionsPageUrl(): string` (delegates to `SettingsRepository::getSalesConditionsPageUrl()`).

---

## 11. Theme Settings Implementation

- **`inc/Admin/SettingsSchema.php` (`VERSION = '1.2.0'`):**
  - Added `pages.sales_conditions_id` (default `0`, published page validation only).
  - Added `brand_archive` group (`specs_enabled`, `max_card_specs`, `spec_attributes`, `fownix_hero_image_url`, `fownix_hero_intro`, `fownix_faq_items`) with strictly empty defaults for all factual/editorial fields — zero fabricated advantages, policies, or FAQs.
- **`inc/Admin/SettingsRepository.php`:**
  - `getSalesConditionsPageUrl()` returns the published page permalink or `''` if unset, deleted, or unpublished — never returns `/cars/`, a guessed URL, or the unified request page.
  - `getConfiguredBrandArchiveSpecs()` returns enabled specification entries in admin-configured order, capped by `max_card_specs`, or `[]` when `specs_enabled` is false.
- **`inc/Admin/AdminPage.php`:**
  - Added `آرشیو برند فونیکس` (`brand_archive`) tab and added `sales_conditions_id` selector to both `brand_archive` and `pages` tabs (targeting the single `pages.sales_conditions_id` key).
  - Registered `brand_archive.specs_enabled` in `$tabCheckboxes` and normalized `spec_attributes` and `fownix_faq_items` lists in `handleSave()` so unchecked/cleared lists replace previous entries cleanly via `SettingsRepository::deepMerge()`.
  - Dynamically renders discovered global (`pa_*`) and custom per-product WooCommerce attributes in a native WordPress admin table with Show checkbox, Display Order input, and optional short label override, preserving previously saved attribute keys even if `yktmvm-core` is temporarily deactivated.

---

## 12. Security Measures

- **Capabilities:** `edit_products` + `edit_post` enforced on product metabox render/save/notices; `manage_options` enforced on Theme Settings render/save/reset.
- **CSRF Protection:** `wp_nonce_field()` + `wp_verify_nonce()` on `CarProductMetaBox`; `check_admin_referer()` on `AdminPage`.
- **Input Hygiene:** `wp_unslash()` applied prior to validation; strict `in_array(..., true)` whitelists for enums; strict regex validation for Market Price and WooCommerce attribute keys; published `page` validation for `sales_conditions_id`; `CoreAdapter::sanitizeSafeUrl()` for URLs.
- **Output Escaping:** Every admin output escaped according to context (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`, `checked`, `selected`).
- **No Raw SQL / No Unsafe Deserialization:** Zero direct SQL queries and zero manual `unserialize()` calls introduced.

---

## 13. Tests Executed and Actual Results

### Environment Capability Disclosure
This container has **no `php` CLI binary**, **no `wp` CLI**, and **no live WordPress/WooCommerce runtime or database**. Only static source inspection and Python-based structural validation could be executed.

### Executed Static Checks

| Check | Method | Result |
| --- | --- | --- |
| PHP headers (`<?php`, `declare(strict_types=1)`, `ABSPATH` guard) across all 7 modified files | Python static lexer script | **PASS (7/7)** |
| Delimiter balance (`{}`, `()`, `[]`, quotes, comments) across all 7 modified files | Python PHP-aware static lexer | **PASS (7/7)** |
| Canonical metadata keys, all 7 legacy keys, exact Persian labels, strict `in_array(..., true)` checks | Python static assertion script | **PASS** |
| Cross-file method signature consistency (`CatalogService` ↔ `CoreAdapter` ↔ `SettingsRepository`) | Python static inspection + manual code review | **PASS** |
| Absence of all prohibited Phase 03 frontend files (`taxonomy-product_brand.php`, `fownix-*.php`, `brand-archive.css`) | Filesystem existence verification | **PASS** |

### Test Matrices Requiring PHP / WordPress / WooCommerce Runtime

| Test Category | Status |
| --- | --- |
| PHP CLI syntax lint (`php -l`) | `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |
| §14.1 Metadata Test Matrix (14 scenarios: availability fallbacks, price status fallbacks, zero `_price > 0` inference, integrity error on `valid` + missing/zero price, empty/valid Market Price) | **Static Logic Verified** / Automated PHPUnit & WP Runtime Execution: `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |
| §14.2 Attribute Extraction Tests (global `pa_*`, custom per-product, missing/empty values, duplicate prevention, mixed/legacy products) | **Static Logic Verified** / WooCommerce Runtime Execution: `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |
| §14.3 Security Tests (unauthorized POST rejection, invalid nonce rejection, tampered enum/numeric rejection, unpublished page ID rejection) | **Static Logic Verified** / Live WordPress Integration Tests: `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |
| Live Staging End-to-End Verification | `NOT EXECUTED — RUNTIME / ENVIRONMENT UNAVAILABLE` |

---

## 14. Regression Analysis

Static inspection confirms **zero modifications** were made to any protected workflow or out-of-scope file:

- `wp-plugin/yktmvm-core/inc/Integration/WooCommerceBusinessBridge.php` — **Untouched**
- `wp-plugin/yktmvm-core/inc/Domain/Request/RequestCheckoutEngine.php` — **Untouched**
- `wp-plugin/yktmvm-core/inc/Domain/Car/InstallmentCalculatorEngine.php` — **Untouched** (continues reading native `$product->get_price()` and `_yktmvm_car_installment` / `_yktmvm_car_purchase_plans` with zero awareness of Market Price or Price Status)
- `wp-plugin/yktmvm-core/inc/Domain/Cart/CartEngine.php` — **Untouched**
- `wp-plugin/yktmvm-core/inc/Domain/Search/SearchEngine.php` — **Untouched**
- `wp-plugin/yktmvm-core/inc/Integration/CatalogQueryController.php` — **Untouched**
- `woocommerce/archive-product.php`, `woocommerce/single-product.php`, `woocommerce/taxonomy-product-cat.php` — **Untouched**
- `template-parts/components/product-card.php`, `template-parts/components/featured-registration-card.php` — **Untouched** (all 5 pre-existing keys of `CoreAdapter::getProductCatalogData()` remain identical)
- `inc/Integration/SeoCompatibility.php`, `inc/Core/AssetManager.php` — **Untouched**
- All 7 pre-existing `_yktmvm_car_*` meta keys — **Untouched** (zero migrations, zero bulk edits, zero automatic price validation)

---

## 15. Remaining Unknowns

The following live-site / database unknowns from Phase 01 remain unresolved due to lack of live staging/database access:

1. Exact live WooCommerce global `pa_*` attribute slugs and whether FOWNIX products also use custom per-product attributes.
2. Actual live content and consistency of `_yktmvm_car_other_name` (still unverified whether it reliably contains English model names).
3. Exact live Sales Conditions page ID and canonical URL (must be selected in Theme Settings once verified; section will remain hidden if unset).
4. Active SEO plugin and its live `product_brand` taxonomy configuration.
5. Actual `product_brand` taxonomy registration source, active brand extension/version, term hierarchy (`fownix` vs. `fownix-nev`), and active template-loader filename (`taxonomy-product_brand.php` vs. `taxonomy-product-brand.php` vs. `archive-product.php`).
6. Live WordPress, WooCommerce, PHP, and HPOS runtime versions.
7. Live business verification of whether WooCommerce `_price` currently reflects official dealer pricing (must be reviewed by editors before setting `_yktmvm_car_price_status = valid`).
8. Owner-approved factual copy for Section 4 (Dealership Advantages) and Section 5 (FAQ) ahead of Phase 03/live launch.

---

## 16. Known Limitations

1. **No Live PHP / WordPress / WooCommerce Runtime in Environment:** Syntax linting (`php -l`), unit tests, WooCommerce attribute CRUD calls, and admin form round-trips must be verified in a real WordPress + WooCommerce staging environment.
2. **Custom Per-Product Attribute Discovery Bound:** `CatalogService::getDiscoveredCustomAttributes()` scans up to 100 published products (clamped `1..250`) via `wc_get_products()` and caches results for 5 minutes (`CUSTOM_ATTR_CACHE_KEY`, invalidated on product metabox save) to prevent admin screen timeouts on large catalogs. If a store has >100 published products and defines a custom attribute only on product #101+, converting that attribute to a global WooCommerce `pa_*` taxonomy is recommended for guaranteed discovery.
3. **No Frontend Visibility Yet:** By design, Phase 02 introduces backend storage, services, adapters, and admin controls only; no public-facing archive or PDP output changes occur until Phase 03 is explicitly approved.

---

## 17. Phase 03 Non-Start Confirmation

**Explicit Confirmation:** Phase 03 (Frontend & UI Implementation) has **NOT started** and is **NOT authorized**. No FOWNIX archive templates, vehicle card components, FAQ templates, public CSS/JS, SEO edits, PDP Market Price rendering, or ZIP packages have been created or modified. Implementation of Phase 03 will begin only after explicit owner review and approval of this Phase 02 report.
