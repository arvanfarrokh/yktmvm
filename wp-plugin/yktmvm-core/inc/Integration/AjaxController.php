<?php
/**
 * FOWNIX 501 Core — Thin Theme-Independent AJAX & No-JS Form Controller.
 *
 * Delegates strictly to Domain Engines (`SearchEngine`, `CartEngine`, `RequestCheckoutEngine`, `AccountEngine`).
 * Preserves non-sensitive submitted values (`full_name`, `phone`, selected `request_type`) on no-JS
 * validation failure without ever storing National ID in URLs or transients.
 *
 * @package YktmvmCore\Integration
 */

declare(strict_types=1);

namespace YktmvmCore\Integration;

use YktmvmCore\Domain\Account\AccountEngine;
use YktmvmCore\Domain\Cart\CartEngine;
use YktmvmCore\Domain\Request\RequestCheckoutEngine;
use YktmvmCore\Domain\Search\SearchEngine;
use YktmvmCore\Domain\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class AjaxController
{
    public function __construct(
        private readonly SearchEngine $searchEngine,
        private readonly CartEngine $cartEngine,
        private readonly RequestCheckoutEngine $requestEngine,
        private readonly AccountEngine $accountEngine
    ) {
    }

    public function register(): void
    {
        add_action('wp_ajax_yktmvm_live_search', [$this, 'handleLiveSearch']);
        add_action('wp_ajax_nopriv_yktmvm_live_search', [$this, 'handleLiveSearch']);

        add_action('wp_ajax_yktmvm_cart_update_qty', [$this, 'handleCartUpdateQty']);
        add_action('wp_ajax_nopriv_yktmvm_cart_update_qty', [$this, 'handleCartUpdateQty']);
        add_action('wp_ajax_yktmvm_cart_remove_item', [$this, 'handleCartRemoveItem']);
        add_action('wp_ajax_nopriv_yktmvm_cart_remove_item', [$this, 'handleCartRemoveItem']);

        add_action('wp_ajax_yktmvm_submit_request', [$this, 'handleSubmitRequestAjax']);
        add_action('wp_ajax_nopriv_yktmvm_submit_request', [$this, 'handleSubmitRequestAjax']);
        add_action('admin_post_yktmvm_submit_request_post', [$this, 'handleSubmitRequestPost']);
        add_action('admin_post_nopriv_yktmvm_submit_request_post', [$this, 'handleSubmitRequestPost']);

        add_action('wp_ajax_yktmvm_account_update_profile', [$this, 'handleAccountProfileUpdate']);
    }

    public function handleLiveSearch(): void
    {
        check_ajax_referer('yktmvm_live_search', 'nonce');

        $query    = isset($_GET['q']) ? sanitize_text_field(wp_unslash((string) $_GET['q'])) : '';
        $category = isset($_GET['category']) ? sanitize_title(wp_unslash((string) $_GET['category'])) : '';
        $sort     = isset($_GET['sort']) ? sanitize_key(wp_unslash((string) $_GET['sort'])) : 'relevance';
        $perPage  = isset($_GET['limit']) ? max(1, min(12, (int) $_GET['limit'])) : 6;

        $result = $this->searchEngine->search([
            'query'    => $query,
            'category' => $category,
            'sort'     => $sort,
            'page'     => 1,
            'per_page' => $perPage,
        ]);

        wp_send_json_success($result);
    }

    public function handleCartUpdateQty(): void
    {
        check_ajax_referer('yktmvm_cart_action', 'nonce');

        $key = isset($_POST['cart_item_key']) ? sanitize_text_field(wp_unslash((string) $_POST['cart_item_key'])) : '';
        $qty = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;

        $result = $this->cartEngine->updateQuantity($key, $qty);
        if ($result['success']) {
            wp_send_json_success($result);
        }
        wp_send_json_error($result, 422);
    }

    public function handleCartRemoveItem(): void
    {
        check_ajax_referer('yktmvm_cart_action', 'nonce');

        $key    = isset($_POST['cart_item_key']) ? sanitize_text_field(wp_unslash((string) $_POST['cart_item_key'])) : '';
        $result = $this->cartEngine->removeItem($key);

        if ($result['success']) {
            wp_send_json_success($result);
        }
        wp_send_json_error($result, 422);
    }

    public function handleSubmitRequestAjax(): void
    {
        $result = $this->requestEngine->processSubmission($_POST);
        if ($result['success']) {
            wp_send_json_success($result);
        }
        wp_send_json_error($result, $result['http_status']);
    }

    public function handleSubmitRequestPost(): void
    {
        $result   = $this->requestEngine->processSubmission($_POST);
        $redirect = wp_get_referer();
        if (! is_string($redirect) || $redirect === '') {
            $redirect = home_url('/');
        }
        $redirect = remove_query_arg(['yktmvm_req_status', 'yktmvm_order_num', 'yktmvm_req_msg', 'yktmvm_flash'], $redirect);

        if ($result['success']) {
            $redirect = add_query_arg([
                'yktmvm_req_status' => 'success',
                'yktmvm_order_num'  => rawurlencode($result['order_number']),
            ], $redirect);
        } else {
            $flashKey = SecurityGuard::storeNoJsFlashState($_POST, $result['message'], $result['field_errors']);
            $redirect = add_query_arg([
                'yktmvm_req_status' => 'error',
                'yktmvm_flash'      => $flashKey,
            ], $redirect);
        }

        wp_safe_redirect($redirect);
        exit;
    }

    public function handleAccountProfileUpdate(): void
    {
        check_ajax_referer('yktmvm_account_action', 'nonce');

        if (! is_user_logged_in()) {
            wp_send_json_error([
                'message' => __('برای ویرایش حساب کاربری ابتدا وارد شوید.', 'yktmvm-core'),
            ], 401);
        }

        $result = $this->accountEngine->updateProfile(get_current_user_id(), $_POST);
        if ($result['success']) {
            wp_send_json_success($result);
        }
        wp_send_json_error($result, 422);
    }
}
