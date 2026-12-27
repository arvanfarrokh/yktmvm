# هسته اختصاصی نمایندگی فونیکس ۵۰۱ (`yktmvm-core`)

**نوع بسته:** افزونه همراه مستقل منطق تجاری (Companion Plugin) برای پروژه FOWNIX 501  
**نویسنده:** محمد فرخوند ([farrokhvand.ir](https://farrokhvand.ir))  
**پیش‌نیاز:** WordPress 6.4+، PHP 8.1+، WooCommerce 8.0+ (سازگار کامل با HPOS)

## مسئولیت‌های معماری افزونه
این افزونه مالک انحصاری تمامی منطق‌های تجاری و عملیاتی مستقل از قالب است تا در صورت تعویض یا غیرفعال‌سازی قالب، هیچ داده یا فرایند حیاتی متوقف نشود:

1. **موتور اعتبارسنجی (`inc/Domain/Validation/`):**
   - `PersianNormalizer`: نرمال‌سازی حروف عربی/فارسی و ارقام فارسی/عربی به لاتین در حافظه.
   - `NationalIdValidator`: اعتبارسنجی کد ملی ۱۰ رقمی ایران با الگوریتم رسمی Mod-11.
   - `RequestTypeValidator`: فهرست قفل‌شده دقیقاً ۴ گزینه (`ثبت نام` پیش‌فرض، `سرویس`، `خرید و فروش`، `طرح جایگزینی`).
2. **امنیت و ضد ثبت تکراری (`inc/Domain/Security/SecurityGuard.php`):** توکن یکتا (Idempotency)، قفل هم‌زمانی، محدودیت نرخ درخواست، حفظ مقادیر غیرحساس فرم در حالت No-JS (بدون ذخیره کد ملی) و لاگر ایمن.
3. **موتور سبد و سفارش ووکامرس (`CartEngine` و `RequestCheckoutEngine`):** ایجاد سفارش واقعی با `wc_create_order()`، وضعیت `on-hold`، متادیتای HPOS (`_yktmvm_request_type` و `_yktmvm_national_id`) و پاک‌سازی سبد صرفاً پس از ذخیره قطعی.
4. **موتور جستجوی مستقل فارسی (`SearchEngine`)** و **لایه دامنه حساب مشتری (`AccountEngine`)** با بررسی مالکیت سفارش.
5. **پل عملیاتی ووکامرس (`WooCommerceBusinessBridge`) و کنترلر AJAX/POST (`AjaxController`):** برچسب «درخواست»، انتقال خودکار، متاباکس و ستون سفارش‌های HPOS/Legacy.
6. **شورتکد `[yktmvm_request_checkout]`:** استفاده از قالب ظاهری قالب فعال در صورت وجود (`template-parts/request/unified-checkout.php`) و ارائه قالب پشتیبان مستقل در `templates/request-checkout-fallback.php`.
7. **تنظیمات عملیاتی (`yktmvm_core_settings`):** انتقال خودکار و بدون حذف داده از گزینه قدیمی `yktmvm_theme_settings` در زمان فعال‌سازی.
