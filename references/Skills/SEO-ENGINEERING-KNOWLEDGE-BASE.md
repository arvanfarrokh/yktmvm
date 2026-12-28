# Technical SEO Engineering Knowledge Base & Reusable Architectural Standard

**Document Classification:** Reusable Technical Engineering Standard  
**Scope:** Cross-Platform Web Architecture, Server/HTTP Semantics, Structured Data, Web Performance, CMS/E-commerce Integration, and Verification Engineering  
**Applicability:** Software Architects, Technical SEO Engineers, Full-Stack & Frontend Developers, CMS/E-commerce Developers, Technical Consultants, and Automated Engineering Agents

---

## Executive Overview

Modern search engine optimization is not a collection of disconnected meta tags or post-launch marketing tweaks—it is a cross-cutting systems engineering discipline spanning HTTP semantics, URL routing, server-side rendering, semantic HTML, accessibility, structured entity modeling, media delivery, frontend performance, caching architecture, and operational reliability.

This knowledge base establishes an authoritative, platform-independent engineering standard for designing, implementing, integrating, and verifying technically SEO-ready websites. It separates **native platform behavior**, **application business logic**, **presentation rendering**, **optional SEO plugins or services**, and **server/infrastructure controls** into clear ownership boundaries—eliminating duplicate output, fragile third-party dependencies, crawl-budget waste, and silent deployment regressions.

### Purpose and Intended Audience

- **Software Architects:** Define non-conflicting responsibility boundaries across platforms, themes, applications, CDNs, and optional SEO tools.
- **Web & Full-Stack Developers:** Implement standards-compliant routing, canonicalization, semantic markup, structured data, image optimization, and Core Web Vitals controls.
- **CMS & E-commerce Developers (including WordPress/WooCommerce):** Leverage native platform APIs, preserve plugin independence, and handle product catalogs, variations, facets, and transactional routes accurately.
- **Technical SEO Engineers & Auditors:** Execute reproducible verification across static code, HTTP responses, rendered DOMs, structured data validators, lab/field telemetry, and search consoles.
- **AI Coding Agents & Future Teams:** Apply measurable acceptance criteria and checklists directly to unrelated codebases without project-specific coupling.

### Research Methodology

This standard synthesizes two independent evidence streams:
1. **Production Codebase Pattern Reconstruction:** Read-only structural analysis of real-world CMS, e-commerce, theme, plugin, performance, accessibility, and SEO-plugin coexistence execution paths—abstracted into generalizable engineering principles with all proprietary identifiers removed.
2. **Primary Standards & Official Documentation Verification:** Independent cross-verification against current specifications and official engineering guides from search engines (Google Search Central, Microsoft Bing Webmaster), standards bodies (IETF, W3C, WHATWG, Schema.org, Sitemaps.org, Open Graph Protocol), performance references (web.dev), and platform documentation (WordPress, WooCommerce, Rank Math, Yoast).

Throughout this document, **normative technical standards** (RFCs, W3C/WHATWG specs) are explicitly distinguished from **search-engine-specific guidelines**, **platform behaviors**, **deprecated mechanisms**, and **emerging or unverified proposals**.

---

## Table of Contents

- [Research Sources and Technical Foundations](#research-sources-and-technical-foundations)
- [1. Search Engine Discovery, Crawling, Rendering, Indexing & Ranking Pipeline](#1-search-engine-discovery-crawling-rendering-indexing--ranking-pipeline)
- [2. SEO Systems Architecture & Ownership Responsibility Model](#2-seo-systems-architecture--ownership-responsibility-model)
- [3. URL Design, Routing, Normalization, Canonicalization & Indexing Controls](#3-url-design-routing-normalization-canonicalization--indexing-controls)
- [4. Semantic HTML, Document Hierarchy & Accessible Information Architecture](#4-semantic-html-document-hierarchy--accessible-information-architecture)
- [5. Metadata Ownership & Search / Social Result Representation](#5-metadata-ownership--search--social-result-representation)
- [6. Structured Data & Entity Modeling (Schema.org JSON-LD)](#6-structured-data--entity-modeling-schemaorg-json-ld)
- [7. Image, Media, Font & Core Web Vitals Rendering Engineering](#7-image-media-font--core-web-vitals-rendering-engineering)
- [8. Platform-Native SEO Architecture & SEO Plugin Coexistence](#8-platform-native-seo-architecture--seo-plugin-coexistence)
- [9. E-commerce SEO Architecture](#9-e-commerce-seo-architecture)
- [10. International, Multilingual & RTL Technical SEO](#10-international-multilingual--rtl-technical-seo)
- [11. Operational SEO, Security, Caching & Deployment Reliability](#11-operational-seo-security-caching--deployment-reliability)
- [12. Evolving Search Interfaces & AI-Assisted Content Discovery](#12-evolving-search-interfaces--ai-assisted-content-discovery)
- [13. Technical SEO Verification & Test Engineering Methodology](#13-technical-seo-verification--test-engineering-methodology)
- [14. Reusable SEO Engineering Standards, Checklists, Maturity Model & Anti-Patterns](#14-reusable-seo-engineering-standards-checklists-maturity-model--anti-patterns)
- [15. Technical Glossary](#15-technical-glossary)

---

# Research Sources and Technical Foundations

All sources listed below were directly consulted during research validation on **2026-12-25** to verify technical requirements, standards compliance, deprecated practices, and platform-specific APIs. Official specifications and primary documentation are prioritized over secondary commentary.

### 1. Search Engine Official Documentation

| Organization | Direct Documentation URL | Subject / Page Reviewed | Authority & Relevance | Chapters Supported |
| --- | --- | --- | --- | --- |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/robots/intro` | Introduction to `robots.txt` & crawl control | Primary Google specification for crawler access vs. indexing controls | Ch. 1, 3, 11, 12 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls` | Consolidating duplicate URLs & canonicalization | Primary Google guidance on `rel="canonical"`, redirects, and duplicate resolution | Ch. 3, 5, 9, 13 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/url-structure` | URL structure & e-commerce parameter hygiene | Primary Google guidance on clean paths, parameters, and crawl efficiency | Ch. 3, 9 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap` | Building and submitting XML sitemaps | Primary Google specification for sitemap limits, canonical inclusion, and discovery | Ch. 1, 3, 8 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/javascript/javascript-seo` | JavaScript SEO basics & Web Rendering Service (WRS) | Primary reference for two-wave crawl/render pipeline, JS metadata, and `noindex` pitfalls | Ch. 1, 3, 5, 12 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag` | Robots meta tag, `data-nosnippet`, and `X-Robots-Tag` HTTP header | Primary specification for page-level and non-HTML indexing/snippet directives | Ch. 3, 5, 11, 12 |
| Google Search Central | `https://developers.google.com/search/docs/specialty/ecommerce/pagination-and-incremental-page-loading` | Pagination, incremental loading & crawlable archive URLs | Primary Google guidance replacing deprecated `rel="next"`/`prev` patterns | Ch. 3, 4, 9 |
| Google Search Central | `https://developers.google.com/search/docs/specialty/international/localized-versions` | Localized versions & `hreflang` implementation | Primary specification for HTML, sitemap, and HTTP header `hreflang` + `x-default` | Ch. 10 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/google-images` | Google Images SEO best practices | Primary reference for image discovery, `alt` text, formats, and responsive markup | Ch. 7 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/structured-data/product` | Product snippet & Merchant listing structured data | Primary Google requirements for `Product`, `Offer`, pricing, availability, policies | Ch. 6, 9 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/structured-data/product-variants` | Product variants (`ProductGroup`, `hasVariant`, `variesBy`) | Primary Google specification for multi-variant e-commerce schema | Ch. 6, 9 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/structured-data/article` | Article / BlogPosting structured data | Primary Google guidance for editorial structured data properties | Ch. 6 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/structured-data/breadcrumb` | Breadcrumb (`BreadcrumbList`) structured data | Primary Google requirements for visible/schema breadcrumb parity | Ch. 4, 6 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/structured-data/organization` | Organization structured data & merchant policies | Primary Google requirements for brand entity identity (`logo`, `sameAs`, policies) | Ch. 6 |
| Google Search Central | `https://developers.google.com/search/docs/appearance/ai-features` | AI Features (AI Overviews) & Search eligibility | Primary Google clarification on standard index eligibility vs. speculative AI tags | Ch. 12 |
| Google Search Central | `https://developers.google.com/search/docs/crawling-indexing/overview-google-crawlers` | Google crawlers (`Googlebot` vs. `Google-Extended`) | Primary reference separating Search crawling from AI training opt-outs | Ch. 3, 12 |
| Microsoft Bing Webmaster | `https://www.bing.com/webmasters/help/webmasters-guidelines-30fba23a` | Bing Webmaster Guidelines (crawling, indexing, canonicals, sitemaps, schema, Copilot) | Primary Microsoft Search specification for Bingbot & AI grounding parity | Ch. 1, 3, 6, 12 |
| IndexNow / Microsoft Bing | `https://www.bing.com/indexnow` | IndexNow open push-notification protocol | Official push-discovery specification for rapid URL create/update/delete pings | Ch. 1, 3, 11 |

### 2. Web Standards and Specifications

| Organization | Direct Documentation URL | Subject / Page Reviewed | Authority & Relevance | Chapters Supported |
| --- | --- | --- | --- | --- |
| IETF | `https://datatracker.ietf.org/doc/html/rfc9309` | RFC 9309 — Robots Exclusion Protocol | Normative IETF standard for `/robots.txt` grammar, longest-match, caching, errors | Ch. 3, 11, 13 |
| IETF | `https://datatracker.ietf.org/doc/html/rfc6596` | RFC 6596 — The Canonical Link Relation | Normative specification defining `rel="canonical"` semantics | Ch. 3, 5 |
| IETF | `https://datatracker.ietf.org/doc/html/rfc9110` | RFC 9110 — HTTP Semantics | Normative HTTP status code definitions (`2xx`, `3xx`, `4xx`, `5xx`) and caching semantics | Ch. 1, 3, 11, 13 |
| WHATWG | `https://html.spec.whatwg.org/` | HTML Living Standard (Sections, Headings, `lang`/`dir`, `rel`, `<img>`, `loading`, `fetchpriority`) | Normative HTML specification governing document semantics and browser resource hints | Ch. 4, 7, 10 |
| W3C WAI | `https://www.w3.org/WAI/ARIA/apg/patterns/breadcrumb/` | WAI-ARIA Authoring Practices Guide — Breadcrumb Pattern | Normative accessibility pattern for `<nav aria-label>`, `<ol>`, and `aria-current="page"` | Ch. 4, 10 |
| W3C WAI | `https://www.w3.org/TR/WCAG22/` | Web Content Accessibility Guidelines (WCAG) 2.2 | Normative accessibility criteria (1.3.1, 2.4.4, 2.4.8, 4.1.2) intersecting semantic SEO | Ch. 4, 7, 10 |
| Sitemaps.org | `https://www.sitemaps.org/protocol.html` | XML Sitemap Protocol 0.9 | Canonical protocol specification (`<urlset>`, `<sitemapindex>`, 50,000 URL / 50 MB limits, W3C Datetime) | Ch. 3, 13 |

### 3. Structured Data and Social Metadata Specifications

| Organization | Direct Documentation URL | Subject / Page Reviewed | Authority & Relevance | Chapters Supported |
| --- | --- | --- | --- | --- |
| Schema.org | `https://schema.org/` | Core vocabulary (`Organization`, `WebSite`, `BlogPosting`, `BreadcrumbList`, `Product`, `ProductGroup`, `Offer`) | Canonical open structured data vocabulary for JSON-LD entity graphs | Ch. 6, 9 |
| Open Graph Protocol | `https://ogp.me/` | Open Graph Protocol specification | Canonical specification for RDFa `prefix`, required `og:title`/`og:type`/`og:image`/`og:url`, and `og:locale` | Ch. 5, 10 |

### 4. Performance and Rendering Documentation

| Organization | Direct Documentation URL | Subject / Page Reviewed | Authority & Relevance | Chapters Supported |
| --- | --- | --- | --- | --- |
| Google web.dev | `https://web.dev/articles/vitals` | Core Web Vitals thresholds & methodology (LCP, INP, CLS) | Authoritative performance specification (LCP $\le 2.5\text{s}$, INP $\le 200\text{ms}$, CLS $\le 0.1$) | Ch. 7, 13 |
| Google web.dev | `https://web.dev/articles/optimize-lcp` | Optimizing Largest Contentful Paint (`fetchpriority`, preload, eager hero images) | Primary browser rendering guidance for LCP prioritization | Ch. 7 |

### 5. CMS, E-commerce Platform & SEO Plugin Documentation

| Organization | Direct Documentation URL | Subject / Page Reviewed | Authority & Relevance | Chapters Supported |
| --- | --- | --- | --- | --- |
| WordPress.org | `https://developer.wordpress.org/reference/functions/wp_robots/` | Native `wp_robots` API, core sitemaps, `rel_canonical`, `title-tag` | Primary WordPress core API reference for native SEO hooks | Ch. 2, 3, 5, 8 |
| WordPress.org | `https://developer.wordpress.org/reference/functions/wp_get_loading_optimization_attributes/` | WordPress core loading optimization (`fetchpriority="high"`, `loading="lazy"`, `decoding="async"`) | Primary WordPress core performance API reference | Ch. 7, 8 |
| WooCommerce | `https://developer.woocommerce.com/docs/theming/theme-development/template-structure/` | WooCommerce template override architecture & hook preservation | Primary WooCommerce theming standard for upgrade-safe overrides | Ch. 8, 9 |
| WooCommerce | `https://developer.woocommerce.com/docs/features/high-performance-order-storage/` | High-Performance Order Storage (HPOS / `custom_order_tables`) & CRUD compliance | Primary WooCommerce data-access specification for order/structured-data safety | Ch. 8, 9 |
| Rank Math | `https://rankmath.com/kb/breadcrumbs/` | Theme breadcrumb integration & `rank_math/json_ld` / frontend filters | Primary SEO plugin developer reference for yielding and hook-level coexistence | Ch. 2, 4, 6, 8 |

> **Source Integrity Note:** Where search engine guidelines (e.g., Google's abandonment of `rel="next"`/`prev` or Google's `ProductGroup` merchant requirements) differ from older blog commentary or W3C/IETF general web specs, this guide explicitly documents both the formal specification and the current search engine behavior.

---

# 1. Search Engine Discovery, Crawling, Rendering, Indexing & Ranking Pipeline

A frequent engineering failure is treating "SEO" as a single stage. Search engines process URLs through a **six-stage pipeline**, and a failure at an earlier stage invalidates engineering investments made in later stages.

```mermaid
flowchart LR
    A["1. Discovery<br/>Links, Sitemaps, IndexNow, Redirects"] --> B["2. Crawling<br/>HTTP Fetch + robots.txt + Crawl Budget"]
    B --> C["3. Rendering<br/>Headless Browser / WRS + JS + APIs"]
    C --> D["4. Indexing<br/>Canonicalization, Deduplication, Parsing, Tokenizing"]
    D --> E["5. Search Appearance<br/>Title, Snippet, Structured Data Rich Results"]
    E --> F["6. Ranking & Grounding<br/>Relevance, Quality, Authority, Query Intent"]

    B -. "Blocked by robots.txt<br/>or 5xx errors" .-> X1["Not Crawled / Throttled"]
    C -. "HTML noindex or<br/>JS error / timeout" .-> X2["Skipped Rendering / Empty DOM"]
    D -. "noindex / duplicate /<br/>soft-404 / thin" .-> X3["Excluded from Index"]
```

### Stage-by-Stage Engineering Distinctions

| Pipeline Stage | Technical Mechanism | Primary Engineering Controls | Classic Failure Modes |
| --- | --- | --- | --- |
| **1. Discovery** | Crawlers find candidate URLs via internal `<a href>` links, external backlinks, XML sitemaps, HTTP redirects, and push protocols (IndexNow for Bing/Yandex). | Crawlable anchor navigation, clean XML sitemaps, low crawl depth, no orphaned content. | Content only reachable via JS `onClick` handlers, search forms, or unlinked archives. |
| **2. Crawling** | Bots evaluate `/robots.txt` (RFC 9309), allocate crawl budget based on host capacity and perceived value, and fetch HTTP responses (RFC 9110). | Fast TTFB, `200`/`301`/`404`/`410` status integrity, lean `robots.txt`, faceted-URL containment. | `robots.txt` blocking CSS/JS or canonical URLs; 5xx spikes throttling crawl rate; infinite parameter traps. |
| **3. Rendering** | For JavaScript-reliant pages, Google queues fetched `200 OK` responses into its Web Rendering Service (WRS), executes JS, and extracts the rendered DOM. Many non-Google and AI bots perform limited or zero JS execution. | Server-Side Rendering (SSR) or Static Site Generation (SSG) for primary content, metadata, links, and structured data. | Raw HTML containing `noindex` (causes WRS to skip JS execution); client-only API calls blocked by CORS/auth or failing timeouts; late JS-swapped canonicals. |
| **4. Indexing** | Search engines cluster duplicate URLs, elect a canonical URL, evaluate robots directives (`noindex`), parse text/media/entities, and store index representations. | Unambiguous self-referencing canonicals, clean `noindex` on non-public/transactional routes, unique substantive content. | Soft 404s (`200 OK` on empty/missing states), contradictory canonicals vs. sitemaps vs. internal links, `robots.txt`-blocked `noindex` pages (crawler never sees `noindex`, URL may be indexed without content). |
| **5. Search Appearance** | Search engines assemble SERP titles, snippets, sitelinks, breadcrumbs, images, and rich results from HTML semantics and JSON-LD. | Accurate `<title>`, meta descriptions, visible-matching JSON-LD, snippet directives (`max-snippet`, `max-image-preview`). | Duplicate `<title>`/`<meta>` tags from competing layers; schema contradicting visible price/stock; unformatted breadcrumbs. |
| **6. Ranking** | Query-time algorithms evaluate relevance, authority, user intent, freshness, locality, and page experience signals. | Clean technical foundation removes crawl/index friction; Core Web Vitals and UX support competitiveness. | Treating technical markup (e.g., meta keywords or arbitrary schema spam) as a direct ranking hack. |

> **Critical Engineering Rule (Crawling vs. Indexing):** Never combine `Disallow:` in `robots.txt` with `<meta name="robots" content="noindex">` on the same URL when your goal is de-indexing. Blocking the crawl prevents the crawler from reading the HTML `noindex` directive, allowing the URL itself to remain indexed from external anchor signals. To prevent indexing, allow crawling and serve `noindex` (via HTML meta or `X-Robots-Tag`), or return `404`/`410` or enforce HTTP authentication (`401`/`403`).

---

# 2. SEO Systems Architecture & Ownership Responsibility Model

The root cause of most technical SEO defects in real-world CMS and custom web applications is **unclear ownership**—for example, a theme hardcoding `<title>` and Open Graph tags while an SEO plugin also emits them, or a custom e-commerce template accidentally disabling platform-native `Product` JSON-LD.

### 2.1 The Six-Layer Responsibility Matrix

| SEO Responsibility | Primary Owner | Secondary / Conditional Owner | Must NOT Duplicate | Conflict Detection Check |
| --- | --- | --- | --- | --- |
| **HTTP Status Codes, Redirects & TLS** | Server / CDN / Application Router | CMS Core (canonical slash/slug redirects) | Theme templates; client-side JS redirects (`window.location`) | Automated `curl -sI` status/hop audit (max 1 redirect hop; zero loops) |
| **`/robots.txt` & `X-Robots-Tag`** | Server / Infrastructure or Dedicated SEO Plugin | CMS Core (virtual `robots.txt` fallback) | Theme files; competing static + virtual `robots.txt` | Fetch `/robots.txt` and inspect `X-Robots-Tag` headers on HTML + non-HTML assets |
| **Document `<title>`** | Native Platform API (e.g., CMS `title-tag`, framework `<head>` manager) | Optional SEO Plugin (editorial override via platform filter) | Hardcoded `<title>` in theme headers or duplicate client-side injection | Assert `document.querySelectorAll('title').length === 1` |
| **Meta Description & Social Tags (OG / Twitter)** | Optional SEO Plugin (when active) | Theme / App Fallback Layer (strictly yielded when SEO plugin active) | Both theme and plugin emitting simultaneously | Assert `<= 1` `meta[name="description"]` and `<= 1` per `og:*` property |
| **Canonical URLs (`rel="canonical"`)** | Native Platform (singular) + SEO Plugin (site-wide) | Theme / App Fallback Layer for platform gaps (e.g., non-singular archives, custom paginated templates) | Multiple `<link rel="canonical">` tags; JS-overridden contradictory canonicals | Assert `link[rel="canonical"].length === 1` on indexable pages; `0` or self-canonical aligned with robots policy |
| **Robots Meta Directives (`noindex`, `nofollow`)** | Native Platform Robots API (e.g., `wp_robots`) + Optional SEO Plugin | Application / Theme Rules for transactional & empty states (yielding when SEO plugin manages robots) | Hardcoded `<meta name="robots">` bypassing platform API | Assert `meta[name="robots"].length <= 1` with no contradictory directives |
| **XML Sitemaps** | Native Platform Sitemaps or Optional SEO Plugin (mutually exclusive) | Application custom providers for non-standard routes | Running two active sitemap generators simultaneously | Verify single `Sitemap:` declaration in `/robots.txt`; HTTP `200` XML validation |
| **Semantic HTML, Landmarks & Headings** | Presentation / Theme / Frontend UI Layer | CMS Editor / Content Components | SEO Plugins (should not alter document landmark structure) | Automated HTML5 validator + heading outline check (single primary `<h1>`) |
| **Breadcrumbs (Visual + `BreadcrumbList`)** | Presentation Layer consumes single trail source (SEO Plugin breadcrumb API if enabled; else platform/theme trail) | Schema Owner emits `BreadcrumbList` matching exact visible trail | Theme emitting `BreadcrumbList` while SEO Plugin or E-commerce core also emits it | Inspect DOM for 1 breadcrumb `<nav>` and JSON-LD for `<= 1` `BreadcrumbList` |
| **Structured Data (JSON-LD)** | Granularly split: Optional SEO Plugin (if Schema module enabled) → E-commerce Core (`Product`) → Theme/App Fallback (`Organization`, `WebSite`, `BlogPosting`, `BreadcrumbList`) | Business Logic Layer provides verified entity fields (never fabricated) | Two systems emitting duplicate `Organization`, `Product`, or `BreadcrumbList` graphs | Parse all `script[type="application/ld+json"]`; verify unique `@id` nodes and zero duplicate primary entities |
| **Images, Responsive `srcset`, `fetchpriority` & Fonts** | Presentation / Frontend Layer + Platform Media Pipeline | CDN Image Optimizer (AVIF/WebP negotiation) | Conflicting `loading="lazy"` on LCP images | Rendered DOM audit: LCP image has `fetchpriority="high"`, no `loading="lazy"`, explicit `width`/`height` |
| **Caching, Compression & Security Headers** | Hosting / CDN / Reverse Proxy | Application cache-control headers (`DONOTCACHEPAGE`, `Cache-Control: private, no-store` on transactional routes) | Page caches serving cached nonces/carts or staging headers to production | Inspect `Cache-Control`, `Vary`, `Content-Encoding`, and response time across anonymous & logged-in sessions |

### 2.2 Architecture Pattern: Plugin Independence vs. Compatibility vs. Dependency

A critical architectural distinction governs CMS and modular web platforms:

```mermaid
flowchart TD
    Req["Incoming HTTP Request"] --> Route{"Route Classification"}
    Route -- "Transactional / Private / 404 / Search" --> Tx["Emit noindex, nofollow<br/>Suppress Public OG & JSON-LD"]
    Route -- "Public Indexable Content" --> PluginCheck{"SEO Plugin Active?"}
    PluginCheck -- "No" --> Native["Native Platform APIs +<br/>Theme/App Fallback Metadata & JSON-LD"]
    PluginCheck -- "Yes" --> YieldMeta["Yield Meta Description, Robots,<br/>Canonicals, OG/Twitter to SEO Plugin"]
    YieldMeta --> SchemaMod{"SEO Plugin Schema<br/>Module Active?"}
    SchemaMod -- "Yes" --> YieldSchema["Yield JSON-LD to SEO Plugin"]
    SchemaMod -- "No (Partial Module Config)" --> KeepSchema["Keep Fallback Essential JSON-LD<br/>(Organization, WebSite, Article, Breadcrumb)"]
    Native --> Ecom{"E-commerce Product View?"}
    KeepSchema --> Ecom
    YieldSchema --> Ecom
    Ecom -- "Platform Product Schema Hook Attached" --> KeepProd["Preserve Native Platform Product JSON-LD"]
    Ecom -- "SEO Plugin Unhooked Platform Product Schema" --> PluginProd["SEO Plugin Owns Product JSON-LD"]
```

- **SEO Readiness (Required Baseline):** The application/theme delivers valid semantic HTML, single `<title>`, accurate canonicals, robots protection on transactional/search views, accessible breadcrumbs, responsive images, and essential zero-fabrication structured data **even when zero third-party SEO plugins are installed**.
- **SEO Plugin Compatibility (Required Integration):** When an administrator installs an SEO plugin (e.g., Rank Math, Yoast SEO, SEOPress, AIOSEO), the theme/application detects it cleanly and yields overlapping responsibilities so **zero duplicate tags or competing schemas** are emitted.
- **SEO Plugin Dependency (Anti-Pattern):** Requiring a specific SEO plugin just to output valid canonicals, robots directives, titles, or essential schema—or assuming that because a plugin is active, every optional sub-module inside it (such as its Schema module or Breadcrumbs module) is turned on.

### 2.3 Granular Module-Level Detection Pattern

A subtle production failure occurs under **partial plugin configurations**—for example, a site activates an SEO plugin for titles and sitemaps, but disables its Schema or Breadcrumbs module. A coarse binary check (`if ( seo_plugin_active() ) return;`) silently strips all structured data or breadcrumbs from the site.

**Correct Architectural Pattern:**
1. **Metadata / Canonical / Robots Yielding:** Check whether a dedicated SEO plugin is active before outputting fallback `<meta name="description">`, archive `<link rel="canonical">`, Open Graph/Twitter cards, or `wp_robots` fallbacks.
2. **Schema Ownership Check (Granular):** Check not only whether the SEO plugin is active, but whether its **Schema module is specifically enabled** (when the plugin exposes a module-status API). If the Schema module is disabled, keep essential fallback JSON-LD active.
3. **E-commerce Product Schema Delegation (Hook-Inspection Pattern):** Rather than duplicating an e-commerce platform's native `Product` JSON-LD generator—or breaking it when customizing a product template layout—check whether the platform's native structured-data hook is still attached before triggering it. If an SEO plugin has unhooked the platform's generator to take ownership, the custom template naturally yields with zero duplication.
4. **Breadcrumbs Delegation (Runtime Availability Pattern):** Render the SEO plugin's breadcrumbs only when the plugin's breadcrumb function exists *and* its breadcrumb setting is actually enabled (checking rendered output or module state); otherwise render the clean accessible HTML fallback from a single shared trail-builder function.

---

# 3. URL Design, Routing, Normalization, Canonicalization & Indexing Controls

### 3.1 URL Architecture & Normalization Rules

- **Clean, Descriptive, Lowercase Paths:** Use human-readable UTF-8/ASCII slugs separated by hyphens (`-`), avoiding opaque database IDs, session tokens, or mixed-case duplicates (`/Products/Shoes` vs. `/products/shoes`).
- **Single Host & Protocol Canonicalization:** Enforce exactly one canonical origin via server-level `301` (or `308`) permanent redirects:
  - `http://` → `https://`
  - `www.` ↔ apex domain (pick one consistently)
  - Trailing slash normalization (`/about` ↔ `/about/` — pick one consistently across router, CMS, canonicals, internal links, and sitemaps)
- **Single-Hop Redirects:** Redirect chains (`http://example.com` → `https://example.com` → `https://www.example.com/` → `https://www.example.com/en/`) waste crawl budget and dilute canonical signals. Collapse multi-hop rules at the edge/server layer into a single `301` hop.

### 3.2 HTTP Status Code Semantics (RFC 9110)

| HTTP Status | Meaning for Crawlers | Correct Engineering Usage | Anti-Pattern to Avoid |
| --- | --- | --- | --- |
| `200 OK` | Valid fetchable resource; eligible for rendering/indexing | Live canonical pages, active archives, active products | Serving "Not Found" or empty error pages with `200 OK` (**Soft 404**) |
| `301 Moved Permanently` | Permanent move; consolidates signals to target | Host/HTTPS normalization, permanent slug migrations, retired product replacements | Redirecting all deleted URLs indiscriminately to the homepage (triggers Soft 404 classification) |
| `302 Found` / `307` | Temporary redirect; keeps original URL indexed | Temporary campaigns, geo-routing fallbacks, session/cart workflow redirects | Using `302` for permanent domain or slug migrations |
| `308 Permanent Redirect` | Permanent redirect preserving HTTP method (`POST`) | Permanent API/endpoint moves where method preservation matters | Using `308` where legacy proxies mishandle it when `301` on `GET` suffices |
| `404 Not Found` | Resource does not exist; drops from index over time | Non-existent paths, removed pages without direct replacements | Returning `200 OK` with custom error copy |
| `410 Gone` | Permanently removed; signals faster de-indexing | Intentionally retired catalogs, expired job/event listings with no equivalent | Using `410` for temporary out-of-stock products |
| `429 Too Many Requests` / `503 Service Unavailable` | Temporary throttling or maintenance | Planned downtime with `Retry-After` header | Returning `503` indefinitely (eventually treated as permanent error) or returning `200` on maintenance pages |
| `500` / `502` / `504` | Server failure; sustained errors reduce crawl rate | Fix immediately; monitor crawler logs | Uncaught type errors or memory exhaustion on archive/bot requests |

### 3.3 Canonicalization Engineering (RFC 6596 & Search Engine Guidelines)

A canonical URL (`<link rel="canonical" href="https://example.com/preferred-url/" />` or HTTP `Link: <https://example.com/preferred-url/>; rel="canonical"`) is a **strong hint, not a rigid directive**. Search engines cross-check it against internal links, XML sitemaps, HTTP redirects, and content similarity.

**Engineering Invariants:**
1. **Absolute, Encoded URLs Only:** Always include scheme (`https://`) and canonical host. Never emit relative canonicals (`/blog/post/`).
2. **Self-Referencing Canonicals on Indexable Pages:** Every unique indexable page (homepage, singular pages, posts, products, category archives, and paginated pages 2+) should reference its own clean canonical URL, stripping tracking parameters (`utm_*`, `fbclid`, `gclid`, `ref`).
3. **Pagination Canonicalization (Critical Distinction):**
   - **Correct:** Page 2 (`/articles/page/2/`) MUST self-canonicalize to `/articles/page/2/`, NOT to Page 1 (`/articles/`). Pointing Page 2+ canonicals to Page 1 tells search engines that Page 2+ are duplicates of Page 1 and suppresses discovery of deeper items.
   - **Deprecated:** Google no longer uses `<link rel="next">` / `<link rel="prev">` as an indexing signal (though standard crawlable `<a href>` pagination links remain mandatory).
   - **Custom Paginated Page-Template Edge Case:** In CMS architectures where a static Page runs a secondary paginated query (e.g., `/blog/page/2/`), the CMS core canonical resolver often defaults to Page 1 *and* core canonical redirection (`redirect_canonical`) may `301` redirect `/page/2/` back to `/page/1/`. Both the canonical URL filter **and** the canonical redirect preservation filter must explicitly recognize paginated static-page templates while never leaking arbitrary filter query strings.
4. **Canonical vs. `noindex` Conflict:** Do not place `noindex` on Page A while setting Page A's `rel="canonical"` to Page B (or vice versa in conflicting clusters). Use `301` redirect for consolidation, `rel="canonical"` for duplicate indexable variants, and `noindex` for pages that should not appear in search results at all.

### 3.4 Robots Exclusion Protocol (`robots.txt`), Meta Robots & `X-Robots-Tag`

| Mechanism | Specification | Scope | Controls Crawling? | Controls Indexing? | Best Use Case |
| --- | --- | --- | --- | --- | --- |
| **`/robots.txt`** | RFC 9309 | Path prefix rules per `User-agent` | **Yes** | **No** (blocked URLs can still be indexed as URL-only listings) | Protecting crawl budget (faceted combos, internal search endpoints, admin paths); declaring `Sitemap:` URLs |
| **`<meta name="robots">`** | Search engine specs | Single HTML document | No (crawler must fetch HTML to read it) | **Yes** (`noindex`, `nofollow`, `nosnippet`, `max-snippet`, `max-image-preview`) | Transactional routes (cart/checkout/account), internal search results, empty archives, staging pages |
| **`X-Robots-Tag` HTTP Header** | Search engine specs | Any HTTP resource (HTML, PDF, images, APIs) | No (crawler must fetch headers) | **Yes** | De-indexing PDFs, downloadable files, media attachments, staging subdomains at Nginx/CDN level |

**RFC 9309 Compliance Notes:**
- File must reside at the root path (`/robots.txt`) per scheme/host/port (`https://example.com/robots.txt` is independent of `https://shop.example.com/robots.txt`).
- Longest-path match takes precedence when both `Allow` and `Disallow` match; on equal length, `Allow` wins.
- Crawlers may cache `/robots.txt` for up to 24 hours; unreachable `5xx` responses on `/robots.txt` can halt crawling of the entire host.
- Never block static CSS, JS, or image assets required to render pages cleanly.

```http
# Example: HTTP X-Robots-Tag for non-HTML downloadable asset (e.g., invoice PDF)
HTTP/2 200 OK
Content-Type: application/pdf
X-Robots-Tag: noindex, nofollow
Cache-Control: private, no-store
```

### 3.5 XML Sitemaps (Sitemaps.org 0.9) & IndexNow

- **Strict Inclusion Policy:** Include **only** canonical URLs returning `200 OK` that are indexable (no `noindex` URLs, no `3xx` redirects, no `4xx`/`5xx` errors, no non-canonical parameter variants).
- **Protocol Limits:** Maximum **50,000 URLs** and **50 MB uncompressed** per sitemap file; split larger sites with a `<sitemapindex>`.
- **Accurate `<lastmod>`:** Populate `<lastmod>` (W3C Datetime / ISO-8601) **only** when the page's substantive content actually changed—never dynamically stamp every URL with `now()` on request. Omit `<changefreq>` and `<priority>` (ignored by Google).
- **IndexNow Push Discovery:** For participating engines (Bing, Yandex, Naver, Seznam), publish the verification key file at the root domain and trigger asynchronous push pings only on genuine content create/update/delete events—never on non-canonical or `noindex` URLs. Remember: IndexNow accelerates *discovery*, not ranking or guaranteed indexing.

---

# 4. Semantic HTML, Document Hierarchy & Accessible Information Architecture

Search engines and assistive technologies parse the same underlying DOM tree. Valid semantic HTML (WHATWG HTML Living Standard) and WCAG 2.2 accessibility patterns directly improve machine comprehension of page structure, entity primacy, and link context.

### 4.1 Semantic Document Landmarks & Heading Hierarchy

- **Required Landmarks:** Every standard HTML document should expose unambiguous structural regions:
  - `<header>` (site banner)
  - `<nav aria-label="...">` (distinct labels when multiple `<nav>` regions exist, e.g., primary navigation, breadcrumb, pagination)
  - `<main id="main-content">` (exactly **one** visible `<main>` landmark per document, paired with a keyboard skip link)
  - `<article>` (self-contained editorial post, product, or case study) and `<section aria-labelledby="...">` (thematic groupings)
  - `<aside>` (complementary sidebar content)
  - `<footer>` (site-wide footer metadata)
- **Heading Outline Discipline:**
  - Exactly **one primary `<h1>`** representing the core topic of the page inside `<main>` (never wrap the site logo in `<h1>` on inner pages).
  - Descend logically (`h1` → `h2` → `h3` → `h4`) without skipping levels purely for visual font sizing—use CSS typography classes instead of choosing heading tags for appearance.
  - Ensure card titles in listing grids sit at `<h2>` (under a page-level `<h1>`) or `<h3>` (under a section `<h2>`), never `<h1>`.

### 4.2 Accessible Breadcrumbs (W3C WAI-ARIA APG + Schema Parity)

Breadcrumbs simultaneously serve user wayfinding (WCAG 2.4.8), screen reader relationships (WCAG 1.3.1, 4.1.2), internal link equity distribution, and `BreadcrumbList` rich results.

**Reference HTML Pattern (W3C WAI-ARIA APG & RTL-Safe):**
```html
<nav class="breadcrumbs" aria-label="Breadcrumb">
  <ol class="breadcrumbs__list">
    <li class="breadcrumbs__item">
      <a href="https://example.com/">Home</a>
    </li>
    <li class="breadcrumbs__item">
      <a href="https://example.com/category/engineering/">Engineering</a>
    </li>
    <li class="breadcrumbs__item">
      <span aria-current="page">Canonical URL Architecture</span>
    </li>
  </ol>
</nav>
```

**Engineering Requirements:**
- Render visual separators (`/`, `›`) via CSS pseudo-elements (`li + li::before`) or `aria-hidden="true"` spans—never raw punctuation announced by screen readers.
- Apply `aria-current="page"` to the terminal active item.
- **Single Source of Truth:** Generate both the visible HTML breadcrumb trail and the `BreadcrumbList` JSON-LD from the exact same normalized data array so visible hierarchy and structured data never drift out of sync.
- Omit breadcrumbs on the homepage and on isolated transactional checkout/error surfaces where hierarchical navigation adds friction or noise.

### 4.3 Internal Linking, Crawlability & Information Architecture

- **Standard Crawlable Anchors:** All indexable navigation, pagination, category filters meant to be indexed, and related-content links MUST use `<a href="https://...">` with descriptive anchor text (WCAG 2.4.4). Never use `<div onclick>`, `<button>`, or `href="javascript:void(0)"` for crawlable routes.
- **Link Qualification Attributes (`rel`):**
  - Paid/sponsored placements: `rel="sponsored"`
  - Untrusted user-generated links (comments, forums): `rel="ugc nofollow"`
  - Never apply `rel="nofollow"` to ordinary internal navigation links (prevents natural internal PageRank/discovery flow; use `noindex` on the destination page instead).
- **Crawl Depth & Orphan Prevention:** Every high-value indexable page should be reachable within 3–4 clicks from the homepage via HTML links—not exclusively via XML sitemaps or internal search.
- **Taxonomy Hygiene:** Avoid spawning thin 1-item tag archives that duplicate category archives; consolidate or `noindex` low-value taxonomies while keeping core topical categories rich, linked, and paginated cleanly.

---

# 5. Metadata Ownership & Search / Social Result Representation

### 5.1 Document `<title>` & Meta Description Standards

- **Unique, Intent-Aligned `<title>`:** One `<title>` per document, managed by the platform's central title API (never hardcoded directly in template HTML). Include primary topic first and brand suffix concisely; ensure paginated archives append page context (e.g., `Articles — Page 2 | Brand`) to prevent duplicate title warnings.
- **Accurate Meta Descriptions:** Derive dynamic fallback descriptions strictly from real, visible content (manual excerpt → stripped body lead → taxonomy description → site tagline), truncated cleanly on word boundaries (~140–160 characters). Never invent placeholder marketing text or repeat identical descriptions across every page.
- **No Obsolete Meta Tags:** Omit `<meta name="keywords">` (ignored by Google; spam vector) and legacy `<meta name="revisit-after">`.

### 5.2 Open Graph Protocol (`ogp.me`) & Twitter/X Cards

Social previews determine share appearance across messaging apps, social feeds, and link unfurlers. Follow the Open Graph specification (`ogp.me`) strictly:

```html
<!-- Minimum Standards-Compliant Social Metadata (Public Indexable Pages Only) -->
<meta property="og:locale" content="en_US" />
<meta property="og:type" content="article" />
<meta property="og:title" content="Canonical URL Architecture for Modern Web Apps" />
<meta property="og:description" content="Engineering guide to preventing duplicate URLs across SSR frameworks and CMS platforms." />
<meta property="og:url" content="https://example.com/articles/canonical-url-architecture/" />
<meta property="og:site_name" content="Example Engineering" />
<meta property="og:image" content="https://example.com/media/canonical-architecture-1200x630.webp" />
<meta property="article:published_time" content="2026-06-15T08:00:00+00:00" />
<meta property="article:modified_time" content="2026-06-16T10:30:00+00:00" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="Canonical URL Architecture for Modern Web Apps" />
<meta name="twitter:description" content="Engineering guide to preventing duplicate URLs across SSR frameworks and CMS platforms." />
<meta name="twitter:image" content="https://example.com/media/canonical-architecture-1200x630.webp" />
```

**Key Invariants:**
- **`og:url` must match `rel="canonical"`:** Prevents social platforms from fragmenting link caches across UTM-tagged URLs.
- **Conditional Image Fallback:** Only output `og:image` / `twitter:image` and `summary_large_image` when a real, publicly accessible absolute image URL exists; otherwise emit `twitter:card="summary"` rather than pointing to broken or fabricated image URLs.
- **Transactional & Private Route Suppression:** Do **not** output public social share metadata (`og:*`, `twitter:*`), public meta descriptions, or public JSON-LD on `404`, internal search (`?s=`), Cart, Checkout, Order Confirmation, or Account Portal routes.

---

# 6. Structured Data & Entity Modeling (Schema.org JSON-LD)

### 6.1 Architectural Principles for Structured Data

1. **JSON-LD Over Microdata/RDFa:** Google explicitly recommends `<script type="application/ld+json">` because it decouples entity graphs from visual HTML layout changes and prevents template edits from corrupting markup.
2. **Connected `@graph` With Stable `@id` URIs:** Model entities inside a single `@graph` array linked via canonical URI fragments (`https://example.com/#organization`, `https://example.com/#website`, `https://example.com/blog/post/#article`) instead of emitting disconnected, redundant JSON-LD blocks.
3. **Strict Visible-Content Parity & Zero Fabrication:** Every property in JSON-LD (price, currency, availability, author name, dates, ratings, contact details, breadcrumb labels) MUST correspond directly to real, visible page content. Never emit fabricated review scores, placeholder phone numbers, or invisible marketing claims—doing so violates Google's structured data spam policies and risks manual actions.
4. **Safe JSON Encoding:** Always encode JSON-LD with Unicode preservation and HTML-context escaping (`JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP` in PHP, or equivalent `</script>` neutralization in JS/TS) to prevent XSS injection via title/description strings.

### 6.2 Reference Connected `@graph` Blueprint (Editorial Article)

```json
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://example.com/#organization",
      "name": "Acme Engineering",
      "url": "https://example.com/",
      "logo": {
        "@type": "ImageObject",
        "url": "https://example.com/assets/logo.png",
        "width": 240,
        "height": 64
      },
      "sameAs": [
        "https://github.com/acme-engineering"
      ]
    },
    {
      "@type": "WebSite",
      "@id": "https://example.com/#website",
      "url": "https://example.com/",
      "name": "Acme Engineering",
      "inLanguage": "en-US",
      "publisher": { "@id": "https://example.com/#organization" }
    },
    {
      "@type": "BlogPosting",
      "@id": "https://example.com/articles/canonical-architecture/#article",
      "headline": "Canonical URL Architecture for Modern Web Apps",
      "description": "Engineering guide to preventing duplicate URLs across SSR frameworks and CMS platforms.",
      "url": "https://example.com/articles/canonical-architecture/",
      "inLanguage": "en-US",
      "datePublished": "2026-06-15T08:00:00+00:00",
      "dateModified": "2026-06-16T10:30:00+00:00",
      "mainEntityOfPage": {
        "@type": "WebPage",
        "@id": "https://example.com/articles/canonical-architecture/"
      },
      "author": {
        "@type": "Person",
        "@id": "https://example.com/author/jane-doe/#person",
        "name": "Jane Doe",
        "url": "https://example.com/author/jane-doe/"
      },
      "publisher": { "@id": "https://example.com/#organization" },
      "image": {
        "@type": "ImageObject",
        "url": "https://example.com/media/canonical-architecture.webp",
        "width": 1440,
        "height": 810
      }
    },
    {
      "@type": "BreadcrumbList",
      "@id": "https://example.com/articles/canonical-architecture/#breadcrumb",
      "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Home", "item": "https://example.com/" },
        { "@type": "ListItem", "position": 2, "name": "Articles", "item": "https://example.com/articles/" },
        { "@type": "ListItem", "position": 3, "name": "Canonical URL Architecture for Modern Web Apps", "item": "https://example.com/articles/canonical-architecture/" }
      ]
    }
  ]
}
```

### 6.3 Product & Variant Structured Data (`Product` vs. `ProductGroup`)

For e-commerce pages, Google distinguishes **Product snippets** (requiring `name` plus at least one of `offers`, `review`, or `aggregateRating`) from **Merchant listings** (requiring full transactional offer properties such as `price`, `priceCurrency`, `availability`, and recommended `MerchantReturnPolicy` / `OfferShippingDetails`).

When a product has multiple purchasable variants (e.g., size, color, tier), model the parent as `ProductGroup` with `productGroupID`, `variesBy`, and `hasVariant` containing individual `Product` nodes (each with distinct `sku`, variant attributes, and `Offer`), rather than collapsing mismatched variant prices into a single misleading `Offer`:

```json
{
  "@context": "https://schema.org",
  "@type": "ProductGroup",
  "@id": "https://example.com/products/cotton-shirt/#productgroup",
  "name": "Classic Cotton T-Shirt",
  "productGroupID": "SHIRT-001",
  "brand": { "@type": "Brand", "name": "Acme Apparel" },
  "variesBy": [
    "https://schema.org/color",
    "https://schema.org/size"
  ],
  "hasVariant": [
    {
      "@type": "Product",
      "sku": "SHIRT-001-BLU-M",
      "name": "Classic Cotton T-Shirt — Blue / M",
      "image": "https://example.com/media/shirt-blue-m.webp",
      "color": "Blue",
      "size": "M",
      "offers": {
        "@type": "Offer",
        "url": "https://example.com/products/cotton-shirt/?color=blue&size=m",
        "priceCurrency": "USD",
        "price": "24.00",
        "availability": "https://schema.org/InStock"
      }
    }
  ]
}
```

---

# 7. Image, Media, Font & Core Web Vitals Rendering Engineering

Performance directly governs both crawler efficiency (server throughput / TTFB) and user page-experience thresholds measured via **Core Web Vitals** (at the 75th percentile of real-user field visits, per web.dev):

| Metric | Measures | Good Threshold | Needs Improvement | Poor | Primary Engineering Levers |
| --- | --- | --- | --- | --- | --- |
| **LCP** (Largest Contentful Paint) | Loading speed of primary viewport content | $\le 2.5\text{s}$ | $2.5\text{s} – 4.0\text{s}$ | $> 4.0\text{s}$ | Fast TTFB, `fetchpriority="high"` on LCP image, NO `loading="lazy"` on LCP, AVIF/WebP, inline/minimal critical CSS, preloaded hero font |
| **INP** (Interaction to Next Paint) | Full-lifecycle UI responsiveness to clicks/taps/keys | $\le 200\text{ms}$ | $200\text{ms} – 500\text{ms}$ | $> 500\text{ms}$ | Break up JS tasks $> 50\text{ms}$, defer non-critical scripts, eliminate forced synchronous layout thrashing, reduce DOM bloat |
| **CLS** (Cumulative Layout Shift) | Visual stability during load & interaction | $\le 0.1$ | $0.1 – 0.25$ | $> 0.25$ | Explicit `width`/`height` or CSS `aspect-ratio` on all media/embeds, `font-display: swap` with metric-matched fallbacks, reserve space for dynamic UI |

### 7.1 Image Discovery & LCP Engineering Rules

```html
<!-- ABOVE-THE-FOLD LCP HERO / PRIMARY PRODUCT IMAGE -->
<img
  src="https://example.com/media/hero-960.webp"
  srcset="https://example.com/media/hero-480.webp 480w,
          https://example.com/media/hero-960.webp 960w,
          https://example.com/media/hero-1440.webp 1440w"
  sizes="(max-width: 960px) 92vw, 760px"
  width="1440"
  height="810"
  alt="Descriptive, concise alternative text matching visible subject"
  loading="eager"
  fetchpriority="high"
  decoding="async"
/>

<!-- BELOW-THE-FOLD ARCHIVE CARD / GALLERY THUMBNAIL -->
<img
  src="https://example.com/media/card-640.webp"
  srcset="https://example.com/media/card-320.webp 320w,
          https://example.com/media/card-640.webp 640w"
  sizes="(max-width: 640px) 92vw, (max-width: 1024px) 46vw, 380px"
  width="640"
  height="400"
  alt="Descriptive card image alt text"
  loading="lazy"
  decoding="async"
/>
```

**Critical Media Engineering Rules:**
- **Never lazy-load the LCP image:** Applying `loading="lazy"` to above-the-fold hero or primary product images forces the browser to delay image fetching until layout calculation completes—directly degrading LCP.
- **Avoid CSS `background-image` for Core Content / LCP Images:** Search engine image indexing relies primarily on HTML `<img>` elements (and `<picture>`), and browsers discover `<img src>` in the HTML preload scanner far earlier than CSS background URLs.
- **Accurate `sizes` Attributes:** Responsive `srcset` without a matching `sizes` attribute defaults to `100vw`, causing mobile and desktop browsers to download oversized thumbnails unnecessarily.
- **Accessible `alt` Text:** Provide concise, factual `alt` text for meaningful images; use empty `alt=""` (and `aria-hidden="true"` on decorative inline SVGs) for purely decorative visuals.

### 7.2 Web Font & Script Loading Discipline

- **Self-Hosted WOFF2 Subsets:** Self-host critical variable or weight-specific `.woff2` fonts to eliminate third-party DNS/TLS handshakes; conditionally `<link rel="preload" as="font" type="font/woff2" crossorigin>` **only** after verifying the physical font file exists on disk (preventing wasted 404 preload requests).
- **Avoid Render-Blocking Scripts:** Load frontend interaction scripts in the footer with `defer` (or ES module semantics), scope route-specific JS/CSS strictly to the views that require them (never load checkout or account portal assets on editorial pages), and avoid third-party tag bloat on the main thread.
- **Source Optimization vs. Measured Performance:** Clean HTML attributes (`fetchpriority`, `width`/`height`, deferred scripts) are *necessary source-level prerequisites*, NOT proof of passing Core Web Vitals. True compliance must be verified using both **lab tools** (Lighthouse, DevTools Performance panel) and **real-user field data** (Chrome User Experience Report / CrUX, Search Console Core Web Vitals report, RUM telemetry).

---

# 8. Platform-Native SEO Architecture & SEO Plugin Coexistence

### 8.1 Platform-Agnostic Architectural Principles

Whether building on a full-stack JS framework (Next.js, Remix, Astro, Nuxt), a custom backend, or a traditional CMS, apply four universal principles:
1. **Consume Native Metadata & Routing APIs First:** Never bypass the platform's central head/title/robots/sitemap manager with ad-hoc inline HTML tags inside individual page templates.
2. **Isolate Durable Data Ownership from Presentation:** Custom content types, taxonomies, rewrite slugs, and structured metadata belong in the application/domain layer—not in volatile presentation templates—so visual redesigns never break URLs or lose metadata.
3. **Fail Safe Under Missing Optional Modules:** Optional SEO integrations must enhance editorial controls without becoming fatal runtime dependencies.
4. **Prevent Dual-Ownership Collisions:** Every SEO output channel (`<title>`, meta description, canonical, robots, OG/Twitter, breadcrumbs, JSON-LD, XML sitemaps) must have **one active owner per HTTP response**.

### 8.2 WordPress & WooCommerce Native SEO Architecture (Platform-Specific Guide)

WordPress (6.x+) and WooCommerce provide substantial built-in technical SEO capabilities that custom themes and plugins must build *with*, not fight against:

| Native Capability | WordPress / WooCommerce API | Architectural Gap or Edge Case | Recommended Engineering Pattern |
| --- | --- | --- | --- |
| **Document `<title>`** | `add_theme_support( 'title-tag' )`, `document_title_parts` | Hardcoding `<title>` in `header.php` causes duplicate titles with SEO plugins. | Delegate `<title>` exclusively to `title-tag` support. |
| **Robots Meta Directives** | `wp_robots` filter array | Core does not automatically `noindex` custom transactional pages or empty custom-post-type archives. | Hook `wp_robots` ONLY when no SEO plugin manages robots; add `noindex, nofollow` on Cart, Checkout, Account, and `noindex, follow` on Search / empty archives. |
| **Canonical URLs** | Core `rel_canonical()` & `get_canonical_url` filter | Core `rel_canonical()` exits early when `! is_singular()`, leaving non-singular archives (categories, tags, CPT archives, Shop) without a fallback canonical when no SEO plugin is active; core `redirect_canonical` may also redirect paginated custom Page templates back to Page 1. | Emit archive fallback `<link rel="canonical">` strictly when `! is_singular()` and no SEO plugin is active; filter `get_canonical_url` and `redirect_canonical` for custom paginated Page templates. |
| **XML Sitemaps** | Core `/wp-sitemap.xml` (`wp_sitemaps_*` filters) | Core sitemaps include public post types, taxonomies, and authors by default (sometimes exposing thin author/tag archives). | Filter `wp_sitemaps_add_provider` / `wp_sitemaps_taxonomies` when running plugin-free; allow SEO plugins to cleanly replace core sitemaps when installed. |
| **Loading Optimization** | `wp_get_loading_optimization_attributes()`, `woocommerce_gallery_image_html_attachment_image_params` | Custom gallery templates or product cards can accidentally apply `loading="lazy"` to the main LCP image. | Explicitly set `loading="eager"`, `fetchpriority="high"`, and accurate `sizes` on primary hero/product LCP images; keep secondary images lazy. |
| **Product JSON-LD** | `WC_Structured_Data::generate_product_data()` (`woocommerce_single_product_summary` → `wp_footer`) | Custom `content-single-product.php` layouts that omit `do_action( 'woocommerce_single_product_summary' )` silently drop WooCommerce's native `Product` JSON-LD when no SEO plugin is active. | Check `has_action( 'woocommerce_single_product_summary', [ WC()->structured_data, 'generate_product_data' ] )` and `has_action( 'wp_footer', [ WC()->structured_data, 'output_structured_data' ] )` before invoking `generate_product_data( $product )`; if an SEO plugin unhooked WooCommerce's generator, yield automatically. |
| **Order Storage (HPOS)** | `FeaturesUtil::declare_compatibility( 'custom_order_tables', ... )` & `WC_Order` CRUD | Legacy `get_post_meta()` calls on order IDs break under HPOS, affecting order schema/tracking hooks. | Use `$order->get_*()` CRUD methods exclusively and declare HPOS compatibility on `before_woocommerce_init`. |

### 8.3 Generic PHP Pattern: Granular SEO Plugin Coexistence (WordPress Reference)

```php
<?php
declare(strict_types=1);

/**
 * Detect whether a major third-party SEO plugin is active.
 * Generic reusable pattern for theme/app fallback yielding.
 */
function app_has_seo_plugin(): bool {
	return defined( 'RANK_MATH_VERSION' )
		|| defined( 'WPSEO_VERSION' )      // Yoast SEO
		|| defined( 'SEOPRESS_VERSION' )   // SEOPress
		|| defined( 'AIOSEO_VERSION' )     // All in One SEO
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
		|| defined( 'SLIM_SEO_VER' );
}

/**
 * Granular check for Schema ownership so disabling an SEO plugin's
 * Schema sub-module does not silently eliminate essential JSON-LD.
 */
function app_seo_plugin_manages_schema(): bool {
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'is_module_active' ) ) {
			return (bool) \RankMath\Helper::is_module_active( 'rich-snippet' );
		}
		return true;
	}

	return app_has_seo_plugin();
}

/**
 * Preserve native WooCommerce Product JSON-LD inside custom product layouts
 * ONLY when WooCommerce still owns it (zero duplication when an SEO plugin takes over).
 */
function app_maybe_trigger_wc_product_schema( $product ): void {
	if (
		! function_exists( 'WC' )
		|| ! isset( WC()->structured_data )
		|| ! is_object( WC()->structured_data )
		|| ! ( $product instanceof WC_Product )
	) {
		return;
	}

	if (
		false !== has_action( 'woocommerce_single_product_summary', array( WC()->structured_data, 'generate_product_data' ) )
		&& false !== has_action( 'wp_footer', array( WC()->structured_data, 'output_structured_data' ) )
	) {
		WC()->structured_data->generate_product_data( $product );
	}
}
```

> **Type-Safety Warning for Hook Callbacks (PHP 8+ with `strict_types=1`):** When registering callbacks on third-party WordPress/WooCommerce filters (e.g., `woocommerce_enable_order_notes_field`, `woocommerce_order_button_text`), avoid strict scalar parameter type declarations (`bool $val`, `string $val`) in files with `declare(strict_types=1)`. Third-party plugins frequently pass `'yes'`/`'no'`, `1`/`0`, or `null` at lower filter priorities, which will throw an uncaught PHP `TypeError` (HTTP 500) under strict typing. Accept untyped/`mixed` filter parameters and cast defensively inside the callback.

---

# 9. E-commerce SEO Architecture

E-commerce systems introduce high-cardinality URL surfaces (variants, filters, sorting, pagination, transactional endpoints) where naive defaults quickly cause crawl-budget exhaustion, duplicate indexing, or broken structured data.

### 9.1 Product Pages & Variant Strategy (Context-Dependent)

Choose the variant URL architecture based on real search demand rather than applying one rigid pattern:

| Scenario | Recommended URL Pattern | Canonical & Schema Strategy |
| --- | --- | --- |
| **Low-search-demand variants** (e.g., S/M/L clothing sizes, service tiers) | Single canonical product URL (`/products/running-shoe/`) with optional query parameters (`?size=m`) for variant pre-selection | Self-canonical parent URL (parameterized URLs canonicalize to parent); emit `ProductGroup` with `hasVariant` `Product` nodes listing each variant's exact `sku`, `price`, and `availability`. |
| **High-search-demand distinct variants** (e.g., "iPhone 16 Pro 256GB Titanium", distinct color/model queries) | Dedicated clean variant URLs (`/products/phone-256gb-titanium/`) | Each variant self-canonicalizes, has unique visible copy/images/title, and links to sibling variants via `isVariantOf` → `ProductGroup`. |

### 9.2 Faceted Navigation, Sorting & Parameter Indexability Matrix

Unconstrained faceted filters (`?color=red&size=m&price_min=10&sort=price_asc&page=4`) create exponential crawl traps ($10^5+$ thin duplicate URLs). Apply an explicit policy per parameter class:

| URL / Parameter Type | Index? | Canonical Target | Crawl Control (`robots.txt` / Links) |
| --- | --- | --- | --- |
| **Primary Category / Taxonomy Pages** (`/category/shoes/`) | **Yes** | Self-canonical | Crawlable `<a href>`, included in XML sitemap |
| **Paginated Category Pages** (`/category/shoes/page/2/`) | **Yes** | Self-canonical (`/page/2/`) | Crawlable `<a href>` pagination; omit from sitemap or include only if needed per site scale |
| **Curated High-Demand Single Facets** (e.g., `/shoes/running/` with genuine demand & unique H1/copy) | **Yes** (intentionally curated) | Self-canonical | Clean static path, crawlable link, included in sitemap |
| **Multi-Facet Combinations** (`?color=blue&size=10&brand=x`) | **No** | Base category URL OR `noindex, follow` | Avoid crawlable `<a href>` explosion (use JS/form controls or `robots.txt` disallow on non-curated filter prefixes once unindexed) |
| **Sort / Per-Page / View Parameters** (`?orderby=price`, `?per_page=48`) | **No** | Base category URL (same page number if paginated) | Do not include in XML sitemaps; block or canonicalize consistently |
| **Tracking / Marketing Parameters** (`?utm_*`, `?gclid`, `?fbclid`) | **No** | Clean URL without tracking params | Strip from canonical, `og:url`, internal links, and sitemaps |
| **Internal Site Search Results** (`/?s=...`, `/search?q=...`) | **No** | Omit or self with `noindex, follow` | `noindex, follow` meta tag; optionally `Disallow: /*?s=` in `robots.txt` on high-crawl sites |

### 9.3 Out-of-Stock & Discontinued Product Lifecycle

- **Temporarily Out of Stock:** Keep HTTP `200 OK`, keep page indexed, update visible UI and JSON-LD `availability` accurately to `https://schema.org/OutOfStock`, and surface related in-stock alternatives. Never return `404` for temporary stockouts.
- **Permanently Discontinued (Direct Replacement Exists):** Return HTTP `301` to the exact successor product.
- **Permanently Discontinued (No Direct Replacement, High External Backlinks / Demand):** Either `301` to the closest parent category (only if truly relevant; avoid homepage dumps) or return `404`/`410` with helpful navigation to active categories—never leave a misleading `200 OK` "item removed" page (**Soft 404**).

### 9.4 Transactional & Authenticated Route Isolation

Cart (`/cart/`), Checkout (`/checkout/`), Order Confirmation (`/checkout/order-received/`), Pay-for-Order (`/checkout/order-pay/`), and Customer Account portals (`/my-account/*`) are **non-public transactional surfaces**:
1. Emit `<meta name="robots" content="noindex, nofollow" />` (or `X-Robots-Tag: noindex, nofollow`).
2. Exclude completely from XML sitemaps and IndexNow pushes.
3. Suppress public `og:*`, `twitter:*`, and public `Organization`/`WebSite`/`BreadcrumbList` JSON-LD so private order endpoints never leak into social caches or rich-result reports.
4. Serve `Cache-Control: private, no-store, max-age=0` (and platform cache-bypass constants) so CDNs/reverse proxies never cache personalized carts, CSRF nonces, or customer PII.

---

# 10. International, Multilingual & RTL Technical SEO

### 10.1 Language, Directionality & Bidirectional Text Integrity

- **Root Document Declarations (WHATWG HTML Standard):** Always set accurate BCP-47 `lang` and explicit `dir` on `<html>`:
  - English LTR: `<html lang="en-US" dir="ltr">`
  - Persian RTL: `<html lang="fa-IR" dir="rtl">`
  - Arabic RTL: `<html lang="ar" dir="rtl">`
- **Inline Mixed-Direction Isolation:** When rendering LTR tokens (SKUs, URLs, emails, phone numbers, English brand names) inside an RTL document—or RTL terms inside an LTR document—apply `dir="ltr"` / `dir="rtl"` and `lang="..."` (plus CSS `unicode-bidi: isolate` / `plaintext`) so both screen readers (WCAG 3.1.2) and visual rendering handle bidirectional strings accurately.
- **CSS Logical Properties:** Prefer `margin-inline-start`, `padding-inline-end`, `text-align: start`, and `border-inline-start` over physical `left`/`right` properties so breadcrumb trails, navigation drawers, and layouts mirror cleanly across RTL and LTR locales.
- **Localized Metadata Parity:** Ensure `<title>`, meta descriptions, `og:locale` (`language_TERRITORY`, e.g., `fa_IR`, `en_US`), JSON-LD `inLanguage`, breadcrumb labels, and `alt` attributes all match the actual language of the rendered page—never mix untranslated template strings with localized content.

### 10.2 `hreflang` Engineering Rules (Google Search Central)

When serving multiple language or regional variants of equivalent content:

```html
<!-- Placed in <head> of EVERY variant page (or equivalently in XML Sitemaps / HTTP Link headers) -->
<link rel="alternate" hreflang="en-us" href="https://example.com/en-us/pricing/" />
<link rel="alternate" hreflang="en-gb" href="https://example.com/en-gb/pricing/" />
<link rel="alternate" hreflang="de-de" href="https://example.com/de-de/preise/" />
<link rel="alternate" hreflang="x-default" href="https://example.com/pricing/" />
```

**Non-Negotiable `hreflang` Invariants:**
1. **Self-Referential:** Every page must include an `hreflang` link pointing to itself.
2. **Strict Reciprocity:** If Page A declares Page B as an alternate, Page B **must** declare Page A back; unreciprocated entries are ignored.
3. **Canonical Alignment:** Every `hreflang` target URL must be a `200 OK`, indexable, self-canonical URL (never point `hreflang` at `3xx` redirects, `404`s, or `noindex` pages).
4. **Valid ISO Codes:** Language via ISO 639-1 (`en`, `de`, `fa`), optional region via ISO 3166-1 Alpha-2 (`en-GB`, never `en-UK`), plus `x-default` for unmatched regions or language-selector gateways.
5. **Single Delivery Channel:** Pick **one** implementation method (HTML `<link>` for small sites, XML Sitemaps for large catalogs, HTTP `Link` headers for PDFs) rather than duplicating across multiple channels where drift occurs.
6. **Avoid Automatic IP-Based Forced Redirects:** Do not force-redirect Googlebot (which predominantly crawls from US IPs) away from localized URLs based solely on GeoIP; use explicit URL structures (ccTLDs, subdomains, or subdirectories like `/en/`, `/de/`) and non-blocking locale banners.

---

# 11. Operational SEO, Security, Caching & Deployment Reliability

Technical SEO is continuously exposed to infrastructure and deployment regressions. Treat the following as operational invariants:

| Operational Risk | Technical Failure Mechanism | Preventive Engineering Control |
| --- | --- | --- |
| **Staging Leak to Search Index** | Staging subdomain gets crawled and indexed alongside production, causing massive duplicate-content dilution. | Enforce HTTP Basic Auth (`401`) or IP allowlisting on staging **plus** `X-Robots-Tag: noindex, nofollow` (never rely solely on `robots.txt`!). |
| **Production `noindex` Leak** | Staging's "Discourage search engines" flag or `X-Robots-Tag: noindex` gets promoted to production during DB/config deployment. | Automated CI/CD post-deploy smoke test asserting homepage & key templates do NOT contain `noindex` or `Disallow: /`. |
| **Accidental `robots.txt` Block** | Deployment overwrites `/robots.txt` with `Disallow: /` or blocks `/wp-content/` / `/assets/` CSS & JS bundles. | Version-control `robots.txt` rules; monitor `/robots.txt` diff alerts in production. |
| **Cached Nonces & Carts** | Full-page CDN/proxy cache caches Checkout or Account HTML containing stale CSRF nonces or user-specific cart fragments. | Emit `Cache-Control: private, no-store` on transactional routes; exclude `/cart*`, `/checkout*`, `/my-account*`, `?wc-ajax=*`, and `admin-ajax.php` at CDN/edge layer. |
| **Sustained `5xx` Crawl Throttling** | Uncaught fatal errors (e.g., strict-type `TypeError`, DB exhaustion, plugin conflict) return `500`/`503` to bots, causing search engines to slash crawl rate and drop URLs. | Strict error logging, graceful plugin-deactivation guards, rate-limit protection that never throttles verified search engine bots (`Googlebot`, `Bingbot`). |
| **HTTPS / Mixed Content / Certificate Expiry** | Expired TLS cert or mixed `http://` canonicals/images trigger browser warnings and break canonical consolidation. | Automated TLS renewal + HSTS (`Strict-Transport-Security`) + single-hop HTTP→HTTPS `301`. |
| **Rewrite / Permalink Breakage** | Theme/plugin update alters custom post type or endpoint slugs without flushing rewrite rules or registering `301` maps. | Treat URL slugs as immutable public APIs; keep redirect maps in server/application config on any slug migration. |

---

# 12. Evolving Search Interfaces & AI-Assisted Content Discovery

Modern discovery increasingly spans traditional search results, **Google AI Overviews**, **Microsoft Bing Copilot**, and independent AI retrieval/training crawlers. Engineers must rigorously separate **verified official requirements** from industry speculation.

### 12.1 Verified Technical Realities (Backed by Official Documentation)

1. **AI Overviews & Bing Copilot Rely on Standard Web Indexes:** Both Google Search Central and Microsoft Bing Webmaster documentation confirm that eligibility for AI-assisted search answers builds directly on standard crawlability, indexability, canonical clarity, accurate structured data, and snippet permissions (`max-snippet`, avoiding `nosnippet`).
2. **No Special "AI Ranking Tags" Exist:** Google explicitly states there are **no** special proprietary meta tags, secret AI schemas, or mandatory files required to appear in AI Overviews.
3. **Crawler Governance — Search Indexing vs. Model Training:**
   - Blocking `Googlebot` in `/robots.txt` blocks Google Search (and therefore AI Overviews).
   - Blocking **`Google-Extended`** in `/robots.txt` opts content out of **Gemini AI model training** without opting out of standard Google Search or AI Overviews.
   - Similarly, organizations can express separate crawling policies for third-party AI bots (`GPTBot`, `OAI-SearchBot`, `ClaudeBot`, `PerplexityBot`, etc.) in `/robots.txt` (RFC 9309), recognizing that `robots.txt` is a voluntary compliance protocol—not a cryptographic access control.
4. **Server-Side HTML Resilience:** While Googlebot executes JavaScript via WRS, many non-Google search crawlers and AI retrieval agents perform minimal or no client-side JavaScript rendering. Delivering core text, headings, links, tables, pricing, availability, and JSON-LD in the **initial SSR HTML response** maximizes universal machine accessibility across both traditional and AI-assisted systems.

### 12.2 Emerging / Non-Standard Proposals (Clearly Distinguished)

- **`/llms.txt` and AI-specific markdown endpoints:** Community proposals (such as `llms.txt`) are **not** currently recognized as web standards or required by Google Search or Bing for indexing or AI search visibility. Treating them as substitutes for semantic HTML, clean URLs, and valid Schema.org JSON-LD is an architectural mistake. If adopted experimentally for developer documentation, maintain them strictly as secondary convenience artifacts—never as primary SEO infrastructure.
- **Unverified "AIO / GEO" Ranking Claims:** No search engine guarantees citations or visibility in AI summaries based on keyword density tricks, synthetic FAQ blocks, or inflated schema markup. Grounding accuracy depends on factual clarity, unambiguous entity identity, verifiable source attribution, and clean HTML/structured data parity.

---

# 13. Technical SEO Verification & Test Engineering Methodology

**Core Verification Axiom:** *Source-code presence does NOT prove runtime correctness, and runtime HTML correctness does NOT prove live search-engine indexing.* Every production release requires multi-layer verification.

### 13.1 Five-Tier Verification Pyramid

| Tier | Verification Level | Tools & Methods | What It Proves | What It Cannot Prove |
| --- | --- | --- | --- | --- |
| **Tier 1** | **Static Source & Build Analysis** | `php -l` / TypeScript `tsc --noEmit` / ESLint / custom AST & regex contract checks | Valid syntax, zero forbidden hardcoded meta/SEO tags outside designated modules, hook presence, safe escaping | Live runtime hook order, plugin conflicts, actual HTTP headers, rendered DOM |
| **Tier 2** | **HTTP Protocol & Response Verification** | `curl -sIL`, automated Playwright/HTTP assertions | Exact status codes (`200`/`301`/`404`/`410`), single-hop redirects, `X-Robots-Tag`, `Cache-Control`, `/robots.txt`, XML sitemap well-formedness | Client-side JS rendering mutations, visual CLS/LCP |
| **Tier 3** | **Rendered DOM & Automated Crawl Audits** | Playwright / Puppeteer DOM assertions, Screaming Frog / Sitebulb / Lumar crawls | Single `<title>`, `<=1` meta description, `1` canonical, heading hierarchy, zero duplicate JSON-LD, broken links, orphan pages, pagination trails, SSR vs. CSR parity | Googlebot-specific indexing decisions, real-user CrUX field metrics |
| **Tier 4** | **Structured Data & Lab Performance** | Schema Markup Validator, Google Rich Results Test, Lighthouse, WebPageTest | Valid JSON-LD syntax, Google rich-result eligibility, LCP/CLS/INP lab diagnostics | Real-user 75th-percentile field performance (CrUX), live SERP rendering |
| **Tier 5** | **Search Engine Consoles & Production Monitoring** | Google Search Console (URL Inspection, Indexing, Enhancements, CWV), Bing Webmaster Tools, server crawl-log analysis, synthetic uptime/SEO monitors | Actual Googlebot/Bingbot crawl behavior, selected canonical vs. declared canonical, live CrUX field CWV, post-deploy regression alerts | Root-cause code defects without correlating back to Tiers 1–3 |

### 13.2 Reproducible Command-Line Verification Snippets

```bash
# 1. Verify HTTP status, single-hop redirect normalization, and response headers
curl -sIL "http://example.com/sample-page" | grep -iE "^(HTTP/|location:|x-robots-tag:|cache-control:|content-type:)"

# 2. Verify /robots.txt accessibility and Sitemap declaration
curl -sS -D - "https://example.com/robots.txt"

# 3. Extract and count critical <head> SEO elements from raw SSR HTML (detect duplicates immediately)
curl -sS "https://example.com/articles/example-post/" | python3 -c "
import sys, re
html = sys.stdin.read()
for label, pat in [
    ('title', r'<title\b[^>]*>.*?</title>'),
    ('meta_desc', r'<meta\b[^>]*name=[\"'\'']description[\"'\''][^>]*>'),
    ('canonical', r'<link\b[^>]*rel=[\"'\'']canonical[\"'\''][^>]*>'),
    ('robots', r'<meta\b[^>]*name=[\"'\'']robots[\"'\''][^>]*>'),
    ('og_title', r'<meta\b[^>]*property=[\"'\'']og:title[\"'\''][^>]*>'),
    ('json_ld', r'<script\b[^>]*type=[\"'\'']application/ld\+json[\"'\''][^>]*>'),
]:
    matches = re.findall(pat, html, flags=re.I|re.S)
    print(f'{label}: count={len(matches)}')
"

# 4. Verify transactional route isolation (must show noindex, nofollow & private/no-store cache)
curl -sS -D /dev/stderr "https://example.com/checkout/" 2>&1 | grep -iE "(x-robots-tag|cache-control|name=.robots.|application/ld\+json|property=.og:)"
```

### 13.3 Comprehensive Page-Type Verification Matrix

| Page Type | What Is Tested | Expected Result | Failure Condition | Primary Method / Tier |
| --- | --- | --- | --- | --- |
| **Homepage** | Status, canonical, `<title>`, meta desc, OG/Twitter, `Organization`+`WebSite` JSON-LD, single `<h1>`, LCP hero image | `200 OK`, self-canonical to `/`, 1 `<h1>`, valid `Organization`+`WebSite`, LCP has `fetchpriority="high"` & no `loading="lazy"` | Missing/duplicate canonical or schema; `noindex` present; lazy-loaded hero | Tiers 2, 3, 4, 5 |
| **Standard Content Page** | Status, self-canonical, breadcrumbs (visual + `BreadcrumbList`), semantic `<main>` + heading order | `200 OK`, self-canonical, accessible `<nav aria-label="Breadcrumb">`, matching `BreadcrumbList` | Duplicate breadcrumbs; skipped heading levels; missing `<main>` | Tiers 2, 3, 4 |
| **Article / Post** | `BlogPosting`/`Article` JSON-LD (`headline`, `datePublished`, `dateModified`, `author`, `publisher`, `image`), `og:type="article"`, canonical | Single valid `BlogPosting` matching visible author/dates/image; zero fabricated values | Missing required properties; duplicate `Article` blocks when SEO plugin active | Tiers 3, 4, 5 |
| **Archives & Taxonomies** | Status, self-canonical, crawlable item links, empty-archive handling | `200 OK`, self-canonical; empty archives emit `noindex, follow` (or `404` if invalid) | Missing canonical on non-singular archive (CMS fallback gap); Soft 404 | Tiers 2, 3 |
| **Paginated Pages (`/page/2/`)** | Canonical URL, core redirect behavior, `<a href>` pagination links, title uniqueness | `200 OK` (no forced redirect to Page 1), self-canonical to `/page/2/`, crawlable prev/next anchors | Canonical pointing to Page 1; `301` back to Page 1; JS-only "Load More" | Tiers 2, 3 |
| **Internal Search (`?s=`)** | Robots directive, metadata/schema suppression | `noindex, follow`, zero public JSON-LD/OG tags, excluded from sitemap | Indexable search pages causing spam/crawl bloat | Tiers 2, 3 |
| **Simple Product Page** | `Product` JSON-LD (`name`, `image`, `offers` price/currency/availability), LCP product image, breadcrumbs | Valid `Product` matching visible price/stock; 0 duplicate `Product` nodes (with & without SEO plugin) | Missing `Product` JSON-LD on custom template; duplicate `Product` blocks; price/stock mismatch | Tiers 3, 4, 5 |
| **Variable Product Page** | `ProductGroup`/`hasVariant` or valid multi-offer `Product` schema, variant crawl/canonical behavior | Accurate price range or variant offers matching visible UI; zero invalid offer errors | Single misleading price contradicting variant selector; broken `Offer` currency | Tiers 3, 4, 5 |
| **Filtered / Sorted Listings** | Parameter handling, canonical / `noindex` / `robots.txt` containment | Non-curated filter/sort URLs do not enter index or XML sitemap | Thousands of parameterized duplicates indexed in GSC | Tiers 2, 3, 5 |
| **Cart, Checkout, Order Endpoints & Account** | Robots meta/header, cache headers, public meta/JSON-LD suppression | `noindex, nofollow`, `Cache-Control: private, no-store`, zero public OG/JSON-LD, excluded from sitemap | Public schema/OG emitted on Checkout; cached nonces; indexed `/my-account/` | Tiers 2, 3, 5 |
| **Redirects & 404 / 410** | Hop count, status code, destination accuracy | `301` single-hop to exact equivalent; `404`/`410` on missing URLs (never `200 OK`) | Multi-hop chains; redirect loops; Soft 404 (`200 OK` on missing page) | Tiers 2, 3, 5 |
| **SEO Plugin On vs. Off Matrix** | Toggle SEO plugin ON (all modules), ON (Schema/Breadcrumbs OFF), and OFF | Zero missing essentials when OFF; zero duplicate tags/schemas when ON; graceful preservation under partial module state | Duplicate `<title>`/canonical/OG/JSON-LD when ON; missing canonicals/JSON-LD when OFF | Tiers 3, 4 |

---

# 14. Reusable SEO Engineering Standards, Checklists, Maturity Model & Anti-Patterns

### 14.1 Requirement Applicability Classification

- **Universal (U):** Required on every public web property regardless of stack.
- **Platform-Specific (P):** Applies to CMS/framework ecosystems (e.g., WordPress/WooCommerce hooks, Next.js metadata API).
- **Conditional (C):** Applies only when the corresponding feature exists (e.g., e-commerce catalog, multilingual `hreflang`, pagination, UGC).
- **Advanced (A):** Applies to high-scale catalogs, complex SPA/SSR architectures, or multi-region platforms.
- **Operational (O):** Continuous post-launch monitoring, alerting, and deployment hygiene.

### 14.2 Architecture Review Checklist

- [ ] **[U]** Single authoritative owner assigned for each of: `<title>`, meta description, canonical, robots, social tags, breadcrumbs, JSON-LD, XML sitemaps, and `/robots.txt`.
- [ ] **[U]** Server-side HTML delivers core text, headings, internal links, canonical, robots meta, and JSON-LD without requiring client-side JS execution.
- [ ] **[P]** Essential technical SEO operates cleanly with zero third-party SEO plugins installed (plugin independence).
- [ ] **[P]** Optional SEO plugins are detected cleanly (including granular Schema/Breadcrumb module checks) with zero duplicate output.
- [ ] **[C]** Transactional, authenticated, and private routes are architecturally isolated (`noindex, nofollow`, `no-store`, zero public OG/JSON-LD, excluded from sitemaps).
- [ ] **[C]** Faceted navigation, sort parameters, and variant URLs follow a documented indexability matrix before launch.
- [ ] **[U]** Durable URL slugs and structured entity fields live in the application/domain layer—not in presentation templates.

### 14.3 Implementation & Compatibility Checklist

- [ ] **[U]** Single-hop `301` normalization enforced for HTTPS, host (`www` vs. apex), and trailing slash.
- [ ] **[U]** Self-referencing absolute canonicals emitted on all indexable pages, including non-singular archives and paginated pages 2+.
- [ ] **[U]** Valid semantic HTML5 landmarks (`<header>`, `<nav aria-label>`, single `<main>`, `<article>`, `<footer>`) and logical heading hierarchy (single primary `<h1>`).
- [ ] **[U]** Accessible breadcrumbs follow W3C WAI-ARIA APG (`<nav aria-label>`, `<ol>`, `aria-current="page"`, CSS/hidden separators) and share a single trail source with `BreadcrumbList`.
- [ ] **[U]** JSON-LD uses connected `@graph` + `@id` URIs, strict visible-content parity, zero fabricated properties, and HTML-safe JSON encoding.
- [ ] **[U]** LCP image uses `<img>` with `loading="eager"`, `fetchpriority="high"`, explicit `width`/`height`, accurate `sizes`/`srcset`, and AVIF/WebP; non-LCP images use `loading="lazy"`.
- [ ] **[C]** E-commerce custom templates preserve platform `Product` / `ProductGroup` JSON-LD via hook-inspection delegation and use HPOS-compliant CRUD APIs (on WooCommerce).
- [ ] **[C]** Multilingual sites implement reciprocal, self-referencing `hreflang` + `x-default`, accurate `lang`/`dir`, and localized metadata parity.
- [ ] **[P]** Strict-typed PHP/TS callbacks on external platform hooks defensively tolerate unexpected third-party filter return types without crashing.

### 14.4 Release-Readiness & Ongoing Monitoring Checklist

- [ ] **[U]** Static syntax validation (`php -l`, `tsc --noEmit`, linters) passes across all modified files.
- [ ] **[U]** Automated HTTP smoke tests verify `200`/`301`/`404`, absence of accidental `noindex` on production, valid `/robots.txt`, and well-formed XML sitemaps.
- [ ] **[P]** Full toggle matrix tested on staging: SEO plugin OFF, SEO plugin ON (full), SEO plugin ON (Schema/Breadcrumbs modules disabled).
- [ ] **[U]** Zero structured data errors in Schema Markup Validator & Google Rich Results Test across every active template type.
- [ ] **[O]** Google Search Console and Bing Webmaster Tools verified with sitemap submitted; automated alerts enabled for `5xx` spikes, `/robots.txt` diffs, canonical drift, indexing drops, and Core Web Vitals regressions.

### 14.5 Measurable SEO Engineering Maturity Model (Non-Arbitrary Criteria)

| Maturity Level | Measurable Verification Gate (Evidence Required) |
| --- | --- |
| **Level 1 — Crawlable & Indexable Baseline** | Verified via HTTP/crawl audit: `200`/`301`/`404` status integrity, valid `/robots.txt`, single canonical origin, XML sitemap with 100% canonical `200 OK` URLs, zero accidental `noindex` on public pages, `noindex` on staging/transactional routes, SSR core content. |
| **Level 2 — Semantic, Accessible & Conflict-Free** | Verified via DOM & plugin-toggle audit: valid HTML5 landmarks, single primary `<h1>`, WAI-ARIA breadcrumbs, zero duplicate `<title>`/`meta`/canonical/OG/JSON-LD with or without SEO plugins, accurate pagination self-canonicals, valid Rich Results Test pass on all core schemas. |
| **Level 3 — Performance & Catalog Engineered** | Verified via lab + field (CrUX) & crawl telemetry: 75th-percentile field LCP $\le 2.5\text{s}$, INP $\le 200\text{ms}$, CLS $\le 0.1$; LCP `fetchpriority="high"` with zero lazy-load conflicts; disciplined faceted/variant indexability with minimal wasted crawl budget; full `hreflang`/RTL parity where applicable. |
| **Level 4 — Continuously Governed & Automated** | Verified via CI/CD & observability: automated pre-release SEO contract tests in CI, post-deploy HTTP/header/robots smoke gates, server bot-log monitoring, Search Console/Bing API anomaly alerting, and documented rollback playbooks. |

### 14.6 Master Technical SEO Anti-Pattern Registry

| Anti-Pattern | Failure Mode | Correct Engineering Alternative |
| --- | --- | --- |
| **Blocking `noindex` URLs in `robots.txt`** | Crawler cannot read `<meta name="robots" content="noindex">`; URL remains indexed as a bare URL entry. | Allow crawl + emit `noindex` (or return `404`/`410`/`401`). |
| **Canonicalizing Page 2+ to Page 1** | Search engines treat deeper archive pages as duplicates of Page 1, starving discovery of older posts/products. | Self-canonicalize each paginated URL (`/page/2/` → `/page/2/`) with crawlable `<a href>` links. |
| **Lazy-Loading Above-the-Fold LCP Images** | Browser delays image discovery until layout settles, severely inflating LCP. | Use `loading="eager"` + `fetchpriority="high"` on LCP image; reserve `loading="lazy"` for below-the-fold media. |
| **Hardcoding SEO Tags in Theme Templates** | Duplicates `<title>`, meta description, canonical, OG, or JSON-LD whenever an SEO plugin is activated. | Use native platform APIs and conditionally yield to active SEO plugins via granular ownership checks. |
| **Binary Plugin Check Dropping Schema** | Disabling an SEO plugin's Schema module causes coarse `if (plugin_active()) return;` guards to suppress all site JSON-LD. | Check module-specific ownership (e.g., whether the Schema module itself is enabled) before yielding. |
| **Fabricating Schema Values** | Fake ratings, placeholder phone numbers, or mismatched prices violate Google spam policies and risk manual actions. | Populate JSON-LD strictly from verified, visible data; omit properties when real data is absent. |
| **JS-Only Navigation & "Load More" Pagination** | Crawlers without click simulation fail to discover deeper catalog/archive items. | Back interactive UI with real `<a href="...">` paginated URLs. |
| **JS-Injected `noindex` or Contradictory Canonicals** | Raw HTML `noindex` prevents WRS rendering; conflicting JS canonicals confuse consolidation. | Emit authoritative robots directives and canonicals in the initial server HTML response. |
| **Full-Page Caching Transactional Endpoints** | Leaks user cart state or serves stale CSRF nonces (`403` AJAX failures) to guests. | Enforce `Cache-Control: private, no-store` and edge cache exclusions on Cart/Checkout/Account/AJAX. |
| **Soft 404s (`200 OK` on Empty/Missing Pages)** | Wastes crawl budget and pollutes index with low-value error shells. | Return authentic HTTP `404` or `410` status codes. |

### 14.7 Reusable Acceptance Criteria (Copy-Paste Ready for Engineering Tickets)

1. **Indexability & Routing:** Every public canonical route returns HTTP `200 OK`, resolves host/HTTPS/slash normalization in $\le 1$ `301` hop, has exactly 1 absolute self-referencing `<link rel="canonical">`, and contains zero `noindex` directives.
2. **Non-Duplication Contract:** Under both *SEO Plugin Disabled* and *SEO Plugin Enabled* states, every public route renders exactly `1` `<title>`, `<= 1` `meta[name="description"]`, `1` `link[rel="canonical"]`, `<= 1` `meta[name="robots"]`, `<= 1` per `og:*` property, and zero duplicate primary Schema.org entities.
3. **Transactional Isolation:** Cart, Checkout, Order Endpoints, Account Portals, and Internal Search return `noindex` directives, emit zero public Open Graph / JSON-LD blocks, are absent from all XML sitemaps, and return non-cacheable headers on session-dependent views.
4. **Structured Data Validity:** Every eligible content/product route passes Schema Markup Validator and Google Rich Results Test with zero critical errors, and 100% of JSON-LD fields match visible rendered page content.
5. **Media & Core Web Vitals Readiness:** Above-the-fold LCP image renders as HTML `<img>` with `fetchpriority="high"`, explicit `width`/`height`, responsive `srcset`/`sizes`, and without `loading="lazy"`; field telemetry targets LCP $\le 2.5\text{s}$, INP $\le 200\text{ms}$, CLS $\le 0.1$.

---

# 15. Technical Glossary

- **Canonical URL (`rel="canonical"`):** The authoritative preferred URL designated (via RFC 6596 link relation, HTTP header, or redirect) to consolidate duplicate or near-duplicate URL variants.
- **CLS (Cumulative Layout Shift):** Core Web Vital quantifying unexpected visual layout movement during a page's lifespan (Good: $\le 0.1$).
- **Crawl Budget:** The combined limit of a host's crawl capacity (server throughput/error tolerance) and search engine crawl demand (perceived value/freshness of URLs).
- **CrUX (Chrome User Experience Report):** Public real-user field performance dataset measuring Core Web Vitals across real Chrome sessions at the 75th percentile.
- **Discovery vs. Crawling vs. Indexing:** Discovery is learning a URL exists; Crawling is fetching its HTTP response; Indexing is parsing, canonicalizing, and storing it for retrieval.
- **Faceted Navigation:** Multi-attribute filtering UI (price, color, size, brand) on listing pages that can generate combinatorial duplicate URLs if unmanaged.
- **HPOS (High-Performance Order Storage):** WooCommerce's dedicated custom database table architecture (`wp_wc_orders*`) replacing legacy `wp_posts`/`wp_postmeta` order storage.
- **`hreflang`:** Link annotation specifying language and optional regional targeting (ISO 639-1 + ISO 3166-1 Alpha-2, plus `x-default`) across localized alternate pages.
- **IndexNow:** Open push-notification HTTP protocol (supported by Bing, Yandex, and partners) enabling instant crawler alerts on URL creation, update, or deletion.
- **INP (Interaction to Next Paint):** Core Web Vital measuring responsiveness across all user clicks, taps, and keyboard interactions throughout a page's lifecycle (Good: $\le 200\text{ms}$).
- **JSON-LD (JavaScript Object Notation for Linked Data):** W3C-recommended JSON serialization embedded in `<script type="application/ld+json">` for expressing Schema.org entity graphs.
- **LCP (Largest Contentful Paint):** Core Web Vital measuring render time of the largest visible image, video poster, or text block in the initial viewport (Good: $\le 2.5\text{s}$).
- **Plugin Independence:** Architectural property where a website's foundational technical SEO remains valid and standards-compliant even when optional third-party SEO plugins are disabled.
- **Soft 404:** A page displaying a "not found" or empty state to users while erroneously returning HTTP `200 OK` instead of `404` or `410`.
- **SSR / SSG / CSR:** Server-Side Rendering (HTML built per request on server), Static Site Generation (HTML pre-built at build time), and Client-Side Rendering (DOM built via browser JS).
- **WRS (Web Rendering Service):** Google's headless Chromium rendering pipeline that executes JavaScript to produce the rendered DOM used for indexing.
- **`X-Robots-Tag`:** HTTP response header carrying robots indexing and snippet directives, applicable to both HTML and non-HTML resources (PDFs, images, APIs).
