<?php
/**
 * Plugin Name: Bale Enterprise Private Lead Form
 * Description: فرم امن و سازمانی ارسال درخواست به پیام‌رسان بله با صف رمزنگاری‌شده (AES-256) و پردازشگر پس‌زمینه خودکار بدون نیاز به تنظیمات سرور.
 * Version: 3.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Security & Systems Architecture Team
 * License: GPL-2.0-or-later
 * Text Domain: bale-private-lead-form
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class YKTP_Bale_Private_Lead_Form {
	const VERSION            = '3.0.0';
	const OPTION_CHAT_ID     = 'yktp_bale_private_lead_chat_id';
	const OPTION_BOT_TOKEN   = 'yktp_bale_private_lead_bot_token';
	const OPTION_QUEUE       = 'yktp_bale_failed_queue_enc';
	const OPTION_NEXT_RETRY  = 'yktp_bale_next_retry_ts'; // فلگ سبک برای بررسی سریع بدون بار روی سرور
	const AJAX_ACTION        = 'yktp_bale_private_lead_submit';
	const ASYNC_ACTION       = 'yktp_bale_async_process_queue';
	const NONCE_ACTION       = 'yktp_bale_private_lead_submit';
	const CRON_HOOK          = 'yktp_bale_cron_process_queue';
	const QUEUE_LOCK         = 'yktp_bale_queue_mutex_lock';
	const RATE_LIMIT         = 3 * MINUTE_IN_SECONDS;
	const MAX_QUEUE_SIZE     = 300;
	const MAX_RETRY_COUNT    = 10;
	const MIN_SUBMIT_TIME    = 3; // حداقل زمان پر کردن فرم توسط انسان (ثانیه)

	/**
	 * لیست مجاز خدمات (Whitelist)
	 */
	public static function get_allowed_services() {
		return array(
			'periodic_service' => 'سرویس دوره‌ای',
			'repairs'          => 'تعمیرات',
			'parts_supply'     => 'تأمین قطعات',
		);
	}

	/**
	 * راه‌اندازی هوک‌های افزونه
	 */
	public static function init() {
		add_shortcode( 'bale_private_lead_form', array( __CLASS__, 'render_form' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_yktp_bale_manual_retry', array( __CLASS__, 'handle_manual_retry' ) );

		// ایجکس ثبت فرم
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'handle_submission' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'handle_submission' ) );

		// ایجکس پس‌زمینه (Non-Blocking Loopback) برای پردازش نامحسوس صف
		add_action( 'wp_ajax_' . self::ASYNC_ACTION, array( __CLASS__, 'handle_async_worker' ) );
		add_action( 'wp_ajax_nopriv_' . self::ASYNC_ACTION, array( __CLASS__, 'handle_async_worker' ) );

		// هوک کرون‌جاب پشتیبان و بررسی هوشمند در پایان لود صفحه
		add_action( self::CRON_HOOK, array( __CLASS__, 'process_failed_queue' ) );
		add_action( 'shutdown', array( __CLASS__, 'maybe_dispatch_background_retry' ), 999 );
	}

	/**
	 * فعال‌سازی افزونه
	 */
	public static function activate() {
		if ( false === get_option( self::OPTION_QUEUE, false ) ) {
			add_option( self::OPTION_QUEUE, array(), '', 'no' ); // autoload = no برای حفظ سرعت سایت
		}
		if ( false === get_option( self::OPTION_NEXT_RETRY, false ) ) {
			add_option( self::OPTION_NEXT_RETRY, 0, '', 'yes' ); // autoload = yes چون فقط یک عدد است
		}
	}

	/**
	 * غیرفعال‌سازی افزونه
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
		delete_transient( self::QUEUE_LOCK );
	}

	/**
	 * محاسبه هوشمند زمان تلاش بعدی (۵ دقیقه، ۱۵ دقیقه، ۱ ساعت و در نهایت ساعت ۹ صبح)
	 */
	private static function calculate_next_retry_time( $attempts ) {
		$now = time();
		if ( $attempts <= 1 ) {
			return $now + ( 5 * MINUTE_IN_SECONDS );
		}
		if ( $attempts === 2 ) {
			return $now + ( 15 * MINUTE_IN_SECONDS );
		}
		if ( $attempts === 3 ) {
			return $now + HOUR_IN_SECONDS;
		}

		// اگر بیش از ۳ بار خطا داد (قطعی طولانی)، تنظیم روی ساعت ۰۹:۰۰ صبح بعدی
		$tz     = wp_timezone();
		$dt_now = new DateTimeImmutable( 'now', $tz );
		$run    = $dt_now->setTime( 9, 0, 0 );
		if ( $run <= $dt_now ) {
			$run = $run->modify( '+1 day' );
		}
		return $run->getTimestamp();
	}

	/**
	 * بررسی فوق‌سریع در انتهای درخواست‌ها: آیا زمان ارسال پیام‌های صف رسیده است؟
	 */
	public static function maybe_dispatch_background_retry() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$next_retry = (int) get_option( self::OPTION_NEXT_RETRY, 0 );
		if ( 0 === $next_retry || time() < $next_retry ) {
			return; // صف خالی است یا هنوز زمان تلاش مجدد نرسیده است
		}

		if ( get_transient( self::QUEUE_LOCK ) ) {
			return; // یک پردازش دیگر هم‌اکنون در حال اجراست
		}

		// تاخیر موقت ۲ دقیقه‌ای روی فلگ تا از ارسال درخواست‌های تکراری همزمان جلوگیری شود
		update_option( self::OPTION_NEXT_RETRY, time() + 120, 'yes' );

		// اگر سرور از PHP-FPM پشتیبانی می‌کند، ابتدا ارتباط مرورگر کاربر را ببند و سپس در پس‌زمینه ارسال کن
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
			self::process_failed_queue();
			return;
		}

		// در غیر این صورت، ارسال یک درخواست پس‌زمینه غیرمسدودکننده (۰.۰۱ ثانیه) به خود وردپرس
		$token = hash_hmac( 'sha256', 'async_queue_worker', wp_salt( 'auth' ) );
		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
				'body'      => array(
					'action' => self::ASYNC_ACTION,
					'token'  => $token,
				),
			)
		);
	}

	/**
	 * دریافت‌کننده درخواست پس‌زمینه (Async Worker)
	 */
	public static function handle_async_worker() {
		$token    = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$expected = hash_hmac( 'sha256', 'async_queue_worker', wp_salt( 'auth' ) );

		if ( ! hash_equals( $expected, $token ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}

		ignore_user_abort( true );
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		}

		self::process_failed_queue();
		wp_die();
	}

	/**
	 * افزودن منوی تنظیمات
	 */
	public static function admin_menu() {
		add_options_page(
			'فرم اختصاصی بله',
			'فرم اختصاصی بله',
			'manage_options',
			'yktp-bale-private-lead-form',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * ثبت تنظیمات
	 */
	public static function register_settings() {
		register_setting(
			'yktp_bale_private_lead_settings',
			self::OPTION_CHAT_ID,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_chat_id' ),
				'default'           => '',
			)
		);
		register_setting(
			'yktp_bale_private_lead_settings',
			self::OPTION_BOT_TOKEN,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_bot_token' ),
				'default'           => '',
			)
		);
	}

	public static function sanitize_chat_id( $value ) {
		$value = trim( (string) $value );
		if ( preg_match( '/^-?[0-9]{1,24}$/', $value ) || preg_match( '/^@[A-Za-z0-9_]{5,64}$/', $value ) ) {
			return $value;
		}
		add_settings_error( self::OPTION_CHAT_ID, 'invalid_chat_id', 'شناسه چت وارد شده معتبر نیست.', 'error' );
		return (string) get_option( self::OPTION_CHAT_ID, '' );
	}

	public static function sanitize_bot_token( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return (string) get_option( self::OPTION_BOT_TOKEN, '' );
		}
		if ( preg_match( '/^[0-9]{5,20}:[A-Za-z0-9_-]{10,}$/', $value ) ) {
			return $value;
		}
		add_settings_error( self::OPTION_BOT_TOKEN, 'invalid_bale_token', 'قالب توکن معتبر نیست؛ توکن قبلی حفظ شد.', 'error' );
		return (string) get_option( self::OPTION_BOT_TOKEN, '' );
	}

	/**
	 * صفحه تنظیمات و مانیتورینگ صف در پیشخوان
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$chat_id    = (string) get_option( self::OPTION_CHAT_ID, '' );
		$queue      = get_option( self::OPTION_QUEUE, array() );
		$queue_size = is_array( $queue ) ? count( $queue ) : 0;
		$next_retry = (int) get_option( self::OPTION_NEXT_RETRY, 0 );
		?>
		<div class="wrap" dir="rtl">
			<h1>تنظیمات و وضعیت فرم سازمانی بله</h1>
			<?php
			settings_errors();
			if ( isset( $_GET['retried'] ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>پردازش صف پیام‌های ناموفق با موفقیت اجرا شد.</p></div>';
			}
			?>
			<form method="post" action="options.php">
				<?php settings_fields( 'yktp_bale_private_lead_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="yktp-bale-bot-token">توکن ربات بله</label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION_BOT_TOKEN ); ?>" id="yktp-bale-bot-token" type="password" class="regular-text" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo get_option( self::OPTION_BOT_TOKEN, '' ) ? esc_attr( 'توکن ذخیره شده است؛ برای حفظ آن خالی بگذارید' ) : esc_attr( 'توکن ربات را وارد کنید' ); ?>" <?php echo get_option( self::OPTION_BOT_TOKEN, '' ) ? '' : 'required'; ?>>
							<p class="description">توکن ذخیره‌شده مجدداً نمایش داده نمی‌شود. برای حفظ توکن فعلی، این فیلد را خالی بگذارید.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yktp-bale-chat-id">شناسه چت مقصد (Chat ID)</label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION_CHAT_ID ); ?>" id="yktp-bale-chat-id" type="text" class="regular-text" value="<?php echo esc_attr( $chat_id ); ?>" autocomplete="off" required>
							<p class="description">شناسه عددی چت خصوصی یا گروه مجاز.</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>

			<hr>
			<h2>وضعیت صف هوشمند پس‌زمینه (بدون نیاز به تنظیمات سرور)</h2>
			<p>پیام‌های ناموفق به صورت <strong>رمزنگاری‌شده (AES-256)</strong> ذخیره شده و به صورت خودکار در پس‌زمینه (ابتدا ۵ دقیقه بعد، سپس ۱۵ دقیقه، ۱ ساعت و در صورت قطعی کامل راس ساعت ۹ صبح) ارسال و از کش پاک می‌شوند.</p>
			<table class="widefat striped" style="max-width:650px">
				<tbody>
					<tr>
						<td><strong>تعداد پیام‌های منتظر در صف:</strong></td>
						<td><?php echo esc_html( number_format_i18n( $queue_size ) ); ?> پیام</td>
					</tr>
					<tr>
						<td><strong>زمان تلاش خودکار بعدی:</strong></td>
						<td>
							<?php
							if ( 0 === $queue_size || 0 === $next_retry ) {
								echo 'صف خالی است (همه پیام‌ها ارسال شده‌اند)';
							} elseif ( $next_retry <= time() ) {
								echo 'در حال پردازش در پس‌زمینه...';
							} else {
								echo esc_html( wp_date( 'Y/m/d - H:i:s', $next_retry ) );
							}
							?>
						</td>
					</tr>
				</tbody>
			</table>

			<?php if ( $queue_size > 0 ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 15px;">
					<input type="hidden" name="action" value="yktp_bale_manual_retry">
					<?php wp_nonce_field( 'yktp_bale_manual_retry_nonce' ); ?>
					<?php submit_button( 'ارسال فوری و تخلیه صف هم‌اکنون', 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * اجرای دستی صف توسط مدیر
	 */
	public static function handle_manual_retry() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'yktp_bale_manual_retry_nonce' );
		delete_transient( self::QUEUE_LOCK );
		self::process_failed_queue();
		wp_safe_redirect( add_query_arg( 'retried', '1', admin_url( 'options-general.php?page=yktp-bale-private-lead-form' ) ) );
		exit;
	}

	/**
	 * تولید توکن زمانی امضا شده (ضد ربات بدون کپچا)
	 */
	private static function generate_time_token() {
		$ts  = time();
		$sig = hash_hmac( 'sha256', (string) $ts, wp_salt( 'nonce' ) );
		return $ts . '.' . $sig;
	}

	/**
	 * اعتبارسنجی توکن زمانی
	 */
	private static function verify_time_token( $token ) {
		$parts = explode( '.', (string) $token );
		if ( count( $parts ) !== 2 ) {
			return false;
		}
		list( $ts, $sig ) = $parts;
		if ( ! ctype_digit( $ts ) ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $ts, wp_salt( 'nonce' ) );
		if ( ! hash_equals( $expected, $sig ) ) {
			return false;
		}
		$elapsed = time() - (int) $ts;
		return ( $elapsed >= self::MIN_SUBMIT_TIME && $elapsed <= 12 * HOUR_IN_SECONDS );
	}

	/**
	 * رندر فرم در فرانت‌اند
	 */
	public static function render_form() {
		$nonce      = wp_create_nonce( self::NONCE_ACTION );
		$time_token = self::generate_time_token();
		$ajax_url   = admin_url( 'admin-ajax.php' );
		$services   = self::get_allowed_services();

		$style = '
		.yktp-bale-form{direction:rtl;text-align:right;max-width:520px;margin:0 auto;font-family:inherit;background:#ffffff;padding:24px;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.05)}
		.yktp-bale-form .yktp-field{margin:0 0 16px}
		.yktp-bale-form label{display:block;margin:0 0 6px;font-weight:600;color:#1e293b;font-size:.95em}
		.yktp-bale-form input,.yktp-bale-form select{box-sizing:border-box;width:100%;min-height:46px;padding:10px 14px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#0f172a;font:inherit;transition:border-color .2s,box-shadow .2s}
		.yktp-bale-form input:focus,.yktp-bale-form select:focus{outline:none;border-color:#2563eb;background:#fff;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
		.yktp-bale-form button{width:100%;min-height:48px;padding:12px 20px;border:0;border-radius:8px;background:#1e40af;color:#fff;font:inherit;font-weight:600;cursor:pointer;transition:background .2s}
		.yktp-bale-form button:hover:not(:disabled){background:#1e3a8a}
		.yktp-bale-form button:disabled{opacity:.65;cursor:wait}
		.yktp-bale-form .yktp-status{margin-top:14px;padding:10px 12px;border-radius:8px;font-size:.92em;display:none}
		.yktp-bale-form .yktp-status.is-visible{display:block}
		.yktp-bale-form .yktp-status.is-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
		.yktp-bale-form .yktp-status.is-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
		.yktp-bale-form .yktp-trap{position:absolute!important;left:-10000px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important}
		';
		wp_register_style( 'yktp-bale-private-lead-inline', false, array(), self::VERSION );
		wp_enqueue_style( 'yktp-bale-private-lead-inline' );
		wp_add_inline_style( 'yktp-bale-private-lead-inline', $style );

		wp_register_script( 'yktp-bale-private-lead-inline', '', array(), self::VERSION, true );
		wp_enqueue_script( 'yktp-bale-private-lead-inline' );
		$script = '
		(function(){
			function init(form){
				if(form.dataset.yktpReady === "1") return;
				form.dataset.yktpReady = "1";
				form.addEventListener("submit", function(event){
					event.preventDefault();
					var button = form.querySelector("button[type=submit]");
					var status = form.querySelector(".yktp-status");
					var data   = new FormData(form);
					data.append("action", "' . esc_js( self::AJAX_ACTION ) . '");
					data.append("nonce", "' . esc_js( $nonce ) . '");
					button.disabled = true;
					status.className = "yktp-status is-visible";
					status.textContent = "در حال ثبت درخواست…";
					status.setAttribute("role", "status");

					fetch("' . esc_url( $ajax_url ) . '", {
						method: "POST",
						credentials: "same-origin",
						body: data
					})
					.then(function(response){ return response.json(); })
					.then(function(result){
						if(result && result.success){
							form.reset();
							if(result.data && result.data.new_ts){
								var tsInput = form.querySelector("input[name=form_ts]");
								if(tsInput) tsInput.value = result.data.new_ts;
							}
							status.className = "yktp-status is-visible is-success";
							status.textContent = (result.data && result.data.message) ? result.data.message : "درخواست شما با موفقیت ثبت شد.";
						} else {
							status.className = "yktp-status is-visible is-error";
							status.textContent = (result && result.data && result.data.message) ? result.data.message : "خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.";
						}
					})
					.catch(function(){
						status.className = "yktp-status is-visible is-error";
						status.textContent = "خطا در برقراری ارتباط. لطفاً اتصال اینترنت خود را بررسی نمایید.";
					})
					.finally(function(){
						button.disabled = false;
					});
				});
			}
			document.querySelectorAll(".yktp-bale-form").forEach(init);
		})();';
		wp_add_inline_script( 'yktp-bale-private-lead-inline', $script );

		ob_start();
		?>
		<form class="yktp-bale-form" method="post" novalidate>
			<div class="yktp-field">
				<label for="yktp-full-name">نام و نام خانوادگی <span aria-hidden="true">*</span></label>
				<input id="yktp-full-name" name="full_name" type="text" maxlength="80" autocomplete="name" required placeholder="مثال: علی محمدی">
			</div>
			<div class="yktp-field">
				<label for="yktp-phone">شماره تلفن همراه <span aria-hidden="true">*</span></label>
				<input id="yktp-phone" name="phone" type="tel" maxlength="15" inputmode="tel" autocomplete="tel" required placeholder="09123456789">
			</div>
			<div class="yktp-field">
				<label for="yktp-car-name">نام خودرو <span aria-hidden="true">*</span></label>
				<input id="yktp-car-name" name="car_name" type="text" maxlength="80" required placeholder="مثال: تیگو 8 پرو ای پلاس 1405">
			</div>
			<div class="yktp-field">
				<label for="yktp-service-type">نوع خدمات <span aria-hidden="true">*</span></label>
				<select id="yktp-service-type" name="service_type" required>
					<option value="" disabled selected>انتخاب کنید...</option>
					<?php foreach ( $services as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="yktp-trap" aria-hidden="true">
				<label for="yktp-website">این فیلد را خالی بگذارید</label>
				<input id="yktp-website" name="website" type="text" tabindex="-1" autocomplete="off">
			</div>
			<input type="hidden" name="form_ts" value="<?php echo esc_attr( $time_token ); ?>">
			<button type="submit">ثبت و ارسال درخواست</button>
			<p class="yktp-status" aria-live="polite"></p>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * تبدیل اعداد فارسی و عربی به انگلیسی
	 */
	private static function normalize_digits( $value ) {
		return strtr(
			(string) $value,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	/**
	 * رمزنگاری AES-256-CBC به همراه امضای HMAC
	 */
	private static function encrypt_payload( $plaintext ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}
		$key    = hash( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
		$iv     = random_bytes( 16 );
		$cipher = openssl_encrypt( $plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			return '';
		}
		$hmac = hash_hmac( 'sha256', $iv . $cipher, $key, true );
		return base64_encode( $iv . $hmac . $cipher );
	}

	/**
	 * رمزگشایی ایمن پیام‌های موجود در صف
	 */
	private static function decrypt_payload( $encoded ) {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return false;
		}
		$raw = base64_decode( (string) $encoded, true );
		if ( false === $raw || strlen( $raw ) <= 48 ) {
			return false;
		}
		$key    = hash( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
		$iv     = substr( $raw, 0, 16 );
		$hmac   = substr( $raw, 16, 32 );
		$cipher = substr( $raw, 48 );

		$calc_hmac = hash_hmac( 'sha256', $iv . $cipher, $key, true );
		if ( ! hash_equals( $hmac, $calc_hmac ) ) {
			return false;
		}
		return openssl_decrypt( $cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
	}

	/**
	 * افزودن پیام ناموفق به صف رمزنگاری‌شده و تنظیم زمان تلاش بعدی
	 */
	private static function enqueue_failed_message( $message ) {
		$encrypted = self::encrypt_payload( $message );
		if ( '' === $encrypted ) {
			return false;
		}

		$queue = get_option( self::OPTION_QUEUE, array() );
		if ( ! is_array( $queue ) ) {
			$queue = array();
		}

		if ( count( $queue ) >= self::MAX_QUEUE_SIZE ) {
			array_shift( $queue );
		}

		$next_try = self::calculate_next_retry_time( 1 );

		$queue[] = array(
			'payload'   => $encrypted,
			'queued_at' => time(),
			'attempts'  => 1,
			'next_try'  => $next_try,
		);

		$saved = update_option( self::OPTION_QUEUE, $queue, 'no' );
		if ( $saved ) {
			$current_next = (int) get_option( self::OPTION_NEXT_RETRY, 0 );
			if ( 0 === $current_next || $next_try < $current_next ) {
				update_option( self::OPTION_NEXT_RETRY, $next_try, 'yes' );
			}
			if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
				wp_schedule_single_event( $next_try, self::CRON_HOOK );
			}
		}

		return $saved;
	}

	/**
	 * ارسال مستقیم پیام به API بله
	 */
	private static function send_to_bale( $message ) {
		$token   = trim( (string) get_option( self::OPTION_BOT_TOKEN, '' ) );
		$chat_id = self::sanitize_chat_id( get_option( self::OPTION_CHAT_ID, '' ) );

		if ( '' === $token || '' === $chat_id || ! preg_match( '/^[0-9]{5,20}:[A-Za-z0-9_-]{10,}$/', $token ) ) {
			return false;
		}

		$url      = 'https://tapi.bale.ai/bot' . rawurlencode( $token ) . '/sendMessage';
		$response = wp_remote_post(
			$url,
			array(
				'timeout'             => 6,
				'redirection'         => 0,
				'blocking'            => true,
				'reject_unsafe_urls'  => true,
				'limit_response_size' => 16384,
				'headers'             => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'                => wp_json_encode(
					array(
						'chat_id' => $chat_id,
						'text'    => $message,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$http_code = (int) wp_remote_retrieve_response_code( $response );
		$body      = json_decode( wp_remote_retrieve_body( $response ), true );
		unset( $response );

		return ( $http_code >= 200 && $http_code < 300 && is_array( $body ) && ! empty( $body['ok'] ) );
	}

	/**
	 * پردازش صف پیام‌های ناموفق و تخلیه کش
	 */
	public static function process_failed_queue() {
		if ( get_transient( self::QUEUE_LOCK ) ) {
			return;
		}
		set_transient( self::QUEUE_LOCK, 1, 3 * MINUTE_IN_SECONDS );

		$queue = get_option( self::OPTION_QUEUE, array() );
		if ( empty( $queue ) || ! is_array( $queue ) ) {
			update_option( self::OPTION_NEXT_RETRY, 0, 'yes' );
			delete_transient( self::QUEUE_LOCK );
			return;
		}

		$now             = time();
		$remaining_queue = array();
		$earliest_next   = 0;
		$network_down    = false;

		foreach ( $queue as $item ) {
			if ( empty( $item['payload'] ) ) {
				continue;
			}

			$item_next = isset( $item['next_try'] ) ? (int) $item['next_try'] : 0;

			// اگر هنوز موعد ارسال این آیتم نرسیده یا در همین حلقه متوجه قطعی بله شده‌ایم، در صف بماند
			if ( $network_down || $item_next > $now ) {
				$remaining_queue[] = $item;
				if ( 0 === $earliest_next || $item_next < $earliest_next ) {
					$earliest_next = $item_next;
				}
				continue;
			}

			$decrypted = self::decrypt_payload( $item['payload'] );
			if ( false === $decrypted ) {
				continue;
			}

			$queued_time = isset( $item['queued_at'] ) ? wp_date( 'Y/m/d H:i', (int) $item['queued_at'] ) : 'نامشخص';
			$retry_text  = $decrypted . "\n\n🔄 [ارسال خودکار از صف پس‌زمینه - زمان ثبت: {$queued_time}]";

			$sent = self::send_to_bale( $retry_text );
			unset( $decrypted, $retry_text );

			if ( ! $sent ) {
				// اگر ارسال ناموفق بود، یعنی بله هنوز قطع است؛ بقیه آیتم‌ها را بیهوده امتحان نکن
				$network_down     = true;
				$attempts         = isset( $item['attempts'] ) ? (int) $item['attempts'] + 1 : 2;
				$item['attempts'] = $attempts;

				if ( $attempts <= self::MAX_RETRY_COUNT ) {
					$item['next_try']  = self::calculate_next_retry_time( $attempts );
					$remaining_queue[] = $item;
					if ( 0 === $earliest_next || $item['next_try'] < $earliest_next ) {
						$earliest_next = $item['next_try'];
					}
				}
			} else {
				usleep( 200000 ); // وقفه ۰.۲ ثانیه‌ای بین ارسال‌های موفق برای رعایت محدودیت بله
			}
		}

		// به‌روزرسانی یا تخلیه کامل کش
		update_option( self::OPTION_QUEUE, $remaining_queue, 'no' );
		update_option( self::OPTION_NEXT_RETRY, $earliest_next, 'yes' );

		if ( $earliest_next > 0 && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( $earliest_next, self::CRON_HOOK );
		}

		delete_transient( self::QUEUE_LOCK );
	}

	/**
	 * بازگشت خطای استاندارد JSON
	 */
	private static function fail( $message = 'خطا در پردازش درخواست! لطفاً مجدداً تلاش کنید.', $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}

	/**
	 * پردازش ارسال فرم کاربر
	 */
	public static function handle_submission() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method ) {
			self::fail( 'متد درخواست نامعتبر است.', 405 );
		}

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			self::fail( 'نشست امنیتی شما منقضی شده است. لطفاً صفحه را رفرش کرده و دوباره تلاش کنید.', 403 );
		}

		$honeypot   = isset( $_POST['website'] ) ? trim( (string) wp_unslash( $_POST['website'] ) ) : '';
		$time_token = isset( $_POST['form_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['form_ts'] ) ) : '';
		if ( '' !== $honeypot || ! self::verify_time_token( $time_token ) ) {
			self::fail( 'درخواست شما توسط سیستم امنیتی رد شد. لطفاً فرم را به آرامی پر کرده و ارسال نمایید.', 400 );
		}

		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		$rate_key  = 'yktp_bale_rl_' . hash_hmac( 'sha256', $remote_ip, wp_salt( 'auth' ) );
		if ( get_transient( $rate_key ) ) {
			self::fail( 'شما به تازگی یک درخواست ثبت کرده‌اید. لطفاً چند دقیقه دیگر تلاش کنید.', 429 );
		}

		$full_name    = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$phone        = isset( $_POST['phone'] ) ? self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
		$car_name     = isset( $_POST['car_name'] ) ? sanitize_text_field( wp_unslash( $_POST['car_name'] ) ) : '';
		$service_type = isset( $_POST['service_type'] ) ? sanitize_key( wp_unslash( $_POST['service_type'] ) ) : '';

		$full_name = trim( preg_replace( '/\s+/u', ' ', $full_name ) );
		$car_name  = trim( preg_replace( '/\s+/u', ' ', $car_name ) );
		$phone     = preg_replace( '/[\s().\-]/', '', trim( $phone ) );
		$phone     = preg_replace( '/^(?:\+98|0098|98)/', '0', $phone );

		$allowed_services = self::get_allowed_services();

		if ( '' === $full_name || mb_strlen( $full_name, 'UTF-8' ) < 3 || mb_strlen( $full_name, 'UTF-8' ) > 80 ) {
			self::fail( 'لطفاً نام و نام خانوادگی معتبر وارد کنید.' );
		}
		if ( ! preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			self::fail( 'لطفاً شماره تلفن همراه را به صورت صحیح (مثال: 09123456789) وارد نمایید.' );
		}
		if ( '' === $car_name || mb_strlen( $car_name, 'UTF-8' ) < 2 || mb_strlen( $car_name, 'UTF-8' ) > 80 ) {
			self::fail( 'لطفاً نام خودرو را به درستی وارد نمایید.' );
		}
		if ( ! isset( $allowed_services[ $service_type ] ) ) {
			self::fail( 'لطفاً یکی از انواع خدمات مجاز را از لیست انتخاب کنید.' );
		}

		set_transient( $rate_key, '1', self::RATE_LIMIT );

		$service_label = $allowed_services[ $service_type ];
		$current_time  = wp_date( 'Y/m/d - H:i' );

		$message = "📋 درخواست جدید خدمات خودرو\n"
			. "👤 نام و نام خانوادگی: {$full_name}\n"
			. "📞 شماره تماس: {$phone}\n"
			. "🚗 نام خودرو: {$car_name}\n"
			. "🛠 نوع خدمات: {$service_label}\n"
			. "⏰ زمان ثبت: {$current_time}";

		unset( $full_name, $phone, $car_name, $service_type, $service_label, $remote_ip, $nonce, $honeypot );

		// تلاش برای ارسال مستقیم به بله
		$sent = self::send_to_bale( $message );

		if ( $sent ) {
			unset( $message );
			// اگر پیام فعلی موفق بود ولی از قبل پیامی در صف مانده، زمان پردازش صف را به الان تغییر بده تا در پس‌زمینه خالی شود
			if ( (int) get_option( self::OPTION_NEXT_RETRY, 0 ) > time() ) {
				update_option( self::OPTION_NEXT_RETRY, time() - 1, 'yes' );
			}
			wp_send_json_success(
				array(
					'message' => 'درخواست شما با موفقیت ثبت و ارسال شد. کارشناسان ما به زودی با شما تماس خواهند گرفت.',
					'new_ts'  => self::generate_time_token(),
				)
			);
		}

		// در صورت عدم موفقیت، ذخیره در صف رمزنگاری‌شده
		$queued = self::enqueue_failed_message( $message );
		unset( $message );

		if ( $queued ) {
			wp_send_json_success(
				array(
					'message' => 'درخواست شما با موفقیت ثبت شد و در نوبت بررسی کارشناسان قرار گرفت.',
					'new_ts'  => self::generate_time_token(),
				)
			);
		}

		self::fail( 'خطا در ثبت درخواست! لطفاً دقایقی دیگر تلاش کنید.', 502 );
	}
}

register_activation_hook( __FILE__, array( 'YKTP_Bale_Private_Lead_Form', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'YKTP_Bale_Private_Lead_Form', 'deactivate' ) );

YKTP_Bale_Private_Lead_Form::init();