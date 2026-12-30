<?php
/**
 * FOWNIX 501 — Brand Archive FAQ Disclosure Section (`template-parts/brand/fownix-faq.php`).
 *
 * Semantic zero-JavaScript RTL disclosure list built with native HTML5 `<details>` / `<summary>`
 * elements. Renders strictly when valid, non-empty owner-configured FAQ entries exist in Theme
 * Settings (`brand_archive.fownix_faq_items`). Outputs zero markup when empty and emits no
 * duplicate or unsupported FAQPage JSON-LD schema.
 *
 * Expected `$args`:
 *   - `items`      (array<int, array{question?: string, answer?: string}>)
 *   - `brand_name` (string)
 *
 * @package Yktmvm\Presentation\Brand
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$rawItems  = (isset($args['items']) && is_array($args['items'])) ? $args['items'] : [];
$brandName = isset($args['brand_name']) && is_string($args['brand_name']) && trim($args['brand_name']) !== ''
    ? trim($args['brand_name'])
    : __('فونیکس', 'yktmvm');

$validItems = [];
foreach ($rawItems as $entry) {
    if (! is_array($entry)) {
        continue;
    }
    $question = (isset($entry['question']) && is_scalar($entry['question']))
        ? trim((string) $entry['question'])
        : '';
    $answer   = (isset($entry['answer']) && is_scalar($entry['answer']))
        ? trim((string) $entry['answer'])
        : '';
    if ($question !== '' && $answer !== '') {
        $validItems[] = [
            'question' => $question,
            'answer'   => $answer,
        ];
    }
}

if (empty($validItems)) {
    return;
}
?>
<!-- Section 05: FAQ -->
<section
    class="yktmvm-section yktmvm-fownix-faq"
    aria-labelledby="yktmvm-fownix-faq-heading"
>
    <div class="yktmvm-container">
        <header class="yktmvm-fownix-section-head">
            <div class="yktmvm-fownix-section-head__text">
                <p class="yktmvm-eyebrow"><?php esc_html_e('پرسش‌های متداول', 'yktmvm'); ?></p>
                <h2 id="yktmvm-fownix-faq-heading" class="yktmvm-fownix-section-head__title">
                    <?php
                    echo esc_html(sprintf(
                        /* translators: %s: brand name */
                        __('سوالات پرتکرار درباره خودروهای %s', 'yktmvm'),
                        $brandName
                    ));
                    ?>
                </h2>
            </div>
        </header>

        <div class="yktmvm-fownix-faq__list">
            <?php foreach ($validItems as $faqItem) : ?>
                <details class="yktmvm-fownix-faq__item">
                    <summary class="yktmvm-fownix-faq__question">
                        <span class="yktmvm-fownix-faq__question-text">
                            <?php echo esc_html($faqItem['question']); ?>
                        </span>
                        <span class="yktmvm-fownix-faq__chevron" aria-hidden="true">
                            <?php echo ComponentRenderer::icon('chevron-left', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                    </summary>
                    <div class="yktmvm-fownix-faq__answer yktmvm-prose">
                        <?php echo wpautop(esc_html($faqItem['answer'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text escaped via esc_html() before wpautop(). ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
