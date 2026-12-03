# سایت خبری azer maku (PHP + SQLite)

صفحه اصلی اسکرولی با نوار زیرنویس اخبار، کاور خبر شاخص، کارت‌های انیمیشنی، پربازدیدترین‌ها و بلوک هر دسته. تمام محتوا فقط از پنل مدیریت (`admin.php`) ویرایش می‌شود.
نیازمندی: PHP 8 یا بالاتر با `pdo_sqlite` و `fileinfo`.

## اجرا روی لینوکس خودتان
    sudo apt install php-cli php-sqlite3
    cd simple-news && php -S localhost:8000
سایت: http://localhost:8000 — پنل: http://localhost:8000/admin.php (بار اول رمز مدیر می‌سازید).

## نصب روی cPanel
1. محتوای پوشه را داخل `public_html` آپلود و Extract کنید (فایل‌ها مستقیم داخل public_html باشند).
2. در **Select PHP Version** نسخه 8.1 یا بالاتر را انتخاب و `pdo_sqlite` و `fileinfo` را تیک بزنید.
3. دسترسی `data` و `uploads` را 755 (اگر خطا داد 775) بگذارید.
4. در **SSL/TLS Status** برای دامنه AutoSSL را اجرا کنید.
5. `دامنه‌شما/admin.php` را باز کنید و رمز مدیر را بسازید.

## کار با پنل
- **خبر جدید / ویرایش / حذف:** تیتر، دسته، لید، متن، عکس و ویدیو. بین پاراگراف‌ها یک خط خالی بگذارید.
- **خبر شاخص:** تیک «خبر شاخص» خبر را در بخش بزرگ بالای صفحه اصلی می‌گذارد (۵ خبر شاخص جدید).
- **نوار زیرنویس:** خودکار از ۱۰ خبر آخر ساخته می‌شود.
- **تنظیمات سایت:** توضیح سایت برای گوگل، متن فوتر و لینک اینستاگرام.

## سئو
- هر صفحه عنوان، توضیح، canonical، Open Graph و داده ساختاریافته (NewsArticle) دارد.
- `sitemap.xml` و `robots.txt` خودکار ساخته می‌شوند. بعد از انتشار، آدرس `دامنه‌شما/sitemap.xml` را در Google Search Console ثبت کنید.
- برای هر عکس خبر، تیتر به‌عنوان متن جایگزین (alt) گذاشته می‌شود.

## فونت و حجم آپلود
- برای فونت وزیرمتن، فایل `Vazirmatn.woff2` را در پوشه `fonts/` بگذارید.
- حد آپلود در `.user.ini` روی ۶۴ مگابایت است؛ در صورت نیاز از **MultiPHP INI Editor** افزایش دهید.

اگر وب‌سرور Nginx است:

    location ^~ /data/ { deny all; }
    location ^~ /uploads/ { location ~ \.(php|phtml)$ { deny all; } }
    location = /sitemap.xml { rewrite ^ /sitemap.php last; }
    location = /robots.txt { rewrite ^ /robots.php last; }
