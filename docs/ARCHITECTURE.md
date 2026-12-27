# معماری ماژولار فونیکس ۵۰۱ (`yktmvm-core` + `yktmvm`)

## تفکیک لایه‌ها میان افزونه همراه و قالب

### ۱. افزونه همراه `wp-plugin/yktmvm-core/` (namespace: `YktmvmCore\`)
- **Domain Layer (`inc/Domain/`):** کد خالص PHP بدون HTML/CSS شامل `PersianNormalizer`، `NationalIdValidator`، `RequestTypeValidator`، `SecurityGuard`، `CartEngine`، `RequestCheckoutEngine`، `SearchEngine` و `AccountEngine`.
- **Integration Layer (`inc/Integration/`):** `WooCommerceBusinessBridge` (دکمه «درخواست»، انتقال خودکار، متاباکس و ستون HPOS/Legacy، ایمیل) و `AjaxController` (۶ مسیر AJAX/POST).
- **Shortcodes & Fallback (`inc/Shortcodes/`, `templates/`, `assets/`):** شورت‌کد `[yktmvm_request_checkout]` که ابتدا `template-parts/request/unified-checkout.php` قالب فعال را بررسی می‌کند و در نبود آن، نمای جایگزین مستقل افزونه را بارگذاری می‌نماید.
- **Operational Settings (`inc/Settings/`, `inc/Admin/`):** گزینه `yktmvm_core_settings` و پنل `تنظیمات عملیاتی`.

### ۲. قالب کلاسیک `wp-theme/yktmvm/` (namespace: `Yktmvm\`)
- **Theme Core (`inc/Core/`):** `ThemeKernel`، `ThemeSetup` (پشتیبانی انتخابی گوتنبرگ و ووکامرس)، `AssetManager` (بارگذاری شرطی CSS/JS و حذف انتخابی استایل بلوک در صفحات فروشگاهی).
- **Graceful Adapter (`inc/Integration/CoreAdapter.php`):** تنها نقطه ارتباط قالب با `yktmvm_core()` با رفتار ایمن در زمان غیرفعال بودن افزونه.
- **Visual Settings & Tokens (`inc/Admin/`):** گزینه `yktmvm_theme_settings`، `AdminPage` (زیرمنوی `تنظیمات ظاهری قالب`) و `TokenCssGenerator`.
- **Presentation Layer (`inc/Presentation/`, `template-parts/`, `woocommerce/`, `page-templates/`):** کامپوننت‌ها و قالب‌های RTL.
