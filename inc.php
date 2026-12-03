<?php
declare(strict_types=1);
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS'])]);
date_default_timezone_set('Asia/Tehran');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

const SITE_NAME = 'azer maku';
const DB_FILE = __DIR__ . '/data/news.sqlite';
const PER_PAGE = 12;

if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $len = null): string {
        $c = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode('', $len === null ? array_slice($c, $start) : array_slice($c, $start, $len));
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s): int { return count(preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: []); }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(dirname(DB_FILE))) mkdir(dirname(DB_FILE), 0750, true);
    $new = !file_exists(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS news (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, lead TEXT NOT NULL, body TEXT NOT NULL, category TEXT NOT NULL DEFAULT 'عمومی', image TEXT, published INTEGER NOT NULL DEFAULT 1, views INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
    $cols = array_column($pdo->query('PRAGMA table_info(news)')->fetchAll(), 'name');
    if (!in_array('video', $cols, true)) $pdo->exec('ALTER TABLE news ADD COLUMN video TEXT');
    if (!in_array('featured', $cols, true)) $pdo->exec('ALTER TABLE news ADD COLUMN featured INTEGER NOT NULL DEFAULT 0');
    if ($new) seed($pdo);
    return $pdo;
}

function seed(PDO $pdo): void {
    $items = [
        ['آغاز ثبت‌نام ناشران در نمایشگاه کتاب شهر', 'ثبت‌نام ناشران برای حضور در نمایشگاه کتاب امسال آغاز شد و برگزارکنندگان از افزایش غرفه‌های کودک و نوجوان خبر می‌دهند.', 'فرهنگی'],
        ['مسیر جدید حمل‌ونقل عمومی به‌زودی افتتاح می‌شود', 'آزمایش‌های ایمنی ایستگاه‌های جدید در حال انجام است و بهره‌برداری رسمی در هفته‌های آینده انجام می‌شود.', 'اجتماعی'],
        ['بازار هفته گذشته؛ آرامش نسبی در قیمت‌ها', 'فعالان بازار از نوسان کمتر قیمت‌ها نسبت به هفته‌های قبل می‌گویند و معاملات با احتیاط ادامه دارد.', 'اقتصادی'],
        ['تیم نوجوانان به مرحله نهایی مسابقات راه یافت', 'تیم پس از یک بازی نزدیک و نفس‌گیر به دور پایانی صعود کرد.', 'ورزشی'],
        ['معرفی ابزار تازه برای خلاصه‌سازی خودکار متن', 'یک شرکت دانش‌بنیان ابزاری برای خلاصه‌سازی متن‌های طولانی در چند ثانیه معرفی کرد.', 'علم و فناوری'],
        ['پاییز در روستاهای ییلاقی؛ مقصدی برای آخر هفته', 'هوای دل‌انگیز و رنگ‌های پاییزی، روستاهای ییلاقی را به مقصد محبوب مسافران تبدیل کرده است.', 'گردشگری'],
        ['نشست نقد و بررسی رمان‌های تازه منتشرشده برگزار شد', 'نویسندگان و منتقدان درباره روندهای تازه ادبیات داستانی گفت‌وگو کردند.', 'فرهنگی'],
        ['افزایش سرعت اینترنت ثابت در چند منطقه', 'اپراتورها از اجرای پروژه ارتقای شبکه در چند منطقه شهری خبر دادند.', 'علم و فناوری'],
    ];
    $st = $pdo->prepare('INSERT INTO news (title, lead, body, category, published, featured, views, created_at) VALUES (?,?,?,?,1,?,?,?)');
    foreach ($items as $i => [$t, $l, $c]) {
        $body = $l . "\n\nجزئیات بیشتر این خبر در روزهای آینده منتشر خواهد شد.\n\nاین خبر نمونه است؛ از پنل مدیریت می‌توانید آن را ویرایش یا حذف کنید.";
        $st->execute([$t, $l, $body, $c, $i < 5 ? 1 : 0, random_int(40, 2500), time() - ($i * 7 + 1) * 3600]);
    }
}

function setting(string $k): ?string {
    $st = db()->prepare('SELECT v FROM settings WHERE k=?'); $st->execute([$k]);
    $v = $st->fetchColumn();
    return $v === false ? null : (string)$v;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute([$k, $v]);
}
function conf(string $k): string {
    $d = ['site_desc' => 'آخرین اخبار، گزارش‌ها و رویدادها در azer maku؛ خبرهای تازه را اینجا دنبال کنید.',
          'about' => 'azer maku؛ خبرهای تازه، گزارش‌ها و رویدادها در یک نگاه.',
          'instagram' => 'https://www.instagram.com/azer_maku.ir'];
    $v = setting($k);
    return ($v !== null && $v !== '') ? $v : ($d[$k] ?? '');
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fa($s): string { return strtr((string)$s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('درخواست نامعتبر است.'); }
}

function pal(string $c): string {
    $p = ['#0f8a86', '#d99a16', '#0f78a0', '#c2552d', '#5b8c3a'];
    return $p[crc32($c) % count($p)];
}
function nav_cats(): array {
    return db()->query('SELECT category FROM news WHERE published=1 GROUP BY category ORDER BY COUNT(*) DESC LIMIT 8')->fetchAll(PDO::FETCH_COLUMN);
}
function cat_id(string $c): string { return 'cat-' . substr(md5($c), 0, 8); }
function read_min(array $n): int { return max(1, (int)ceil(count(preg_split('/\s+/u', trim($n['body'] ?? $n['lead']))) / 180)); }

function site_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $host = preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https://' : 'http://') . $host . $dir;
}
function abs_url(string $path = ''): string { return site_url() . '/' . ltrim($path, '/'); }

function jdate(int $ts): string {
    [$gy, $gm, $gd] = array_map('intval', explode('-', date('Y-n-j', $ts)));
    $g = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    if ($gy > 1600) { $jy = 979; $gy -= 1600; } else { $jy = 0; $gy -= 621; }
    $gy2 = $gm > 2 ? $gy + 1 : $gy;
    $d = 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $g[$gm - 1];
    $jy += 33 * intdiv($d, 12053); $d %= 12053;
    $jy += 4 * intdiv($d, 1461); $d %= 1461;
    if ($d > 365) { $jy += intdiv($d - 1, 365); $d = ($d - 1) % 365; }
    if ($d < 186) { $jm = 1 + intdiv($d, 31); $jd = 1 + $d % 31; }
    else { $jm = 7 + intdiv($d - 186, 30); $jd = 1 + ($d - 186) % 30; }
    $m = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    return fa("$jd {$m[$jm - 1]} $jy");
}
function jtime(int $ts): string { return fa(date('H:i', $ts)); }
function jyear(): string { $p = explode(' ', jdate(time())); return end($p); }

/** تصویر جایگزین برندی (کوه و رود) وقتی خبر عکس ندارد */
function ph(string $cat): string {
    return '<svg class="ph" viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="400" height="250" fill="' . pal($cat) . '"/>'
        . '<path d="M0 250V150L90 70l70 70 60-50 110 90 70-40v110z" fill="#000" opacity=".2"/>'
        . '<path d="M0 250V190l110-70 80 60 70-40 140 90v20z" fill="#fff" opacity=".16"/>'
        . '<path d="M0 225c80-30 140 20 220-6s120-14 180-2v33H0z" fill="#fff" opacity=".3"/></svg>';
}

function head(string $title = '', string $desc = '', bool $noindex = false, array $o = []): void {
    $full = $title !== '' ? $title . ' | ' . SITE_NAME : SITE_NAME . ' | خبرهای تازه';
    $desc = $desc !== '' ? mb_substr(trim(preg_replace('/\s+/u', ' ', $desc)), 0, 160) : conf('site_desc');
    $canon = $o['canonical'] ?? abs_url(basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? '' : basename($_SERVER['SCRIPT_NAME']));
    $img = $o['image'] ?? abs_url('assets/og.jpg');
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($full) . '</title><meta name="description" content="' . e($desc) . '">';
    echo '<meta name="theme-color" content="#0b2b2e"><link rel="icon" type="image/png" href="assets/favicon.png"><link rel="apple-touch-icon" href="assets/apple-touch-icon.png">';
    if ($noindex) echo '<meta name="robots" content="noindex,nofollow">';
    else {
        echo '<link rel="canonical" href="' . e($canon) . '"><meta name="robots" content="index,follow,max-image-preview:large">';
        echo '<meta property="og:site_name" content="' . e(SITE_NAME) . '"><meta property="og:locale" content="fa_IR"><meta property="og:type" content="' . e($o['type'] ?? 'website') . '">';
        echo '<meta property="og:title" content="' . e($full) . '"><meta property="og:description" content="' . e($desc) . '"><meta property="og:url" content="' . e($canon) . '"><meta property="og:image" content="' . e($img) . '">';
        echo '<meta name="twitter:card" content="summary_large_image">';
        if (!empty($o['ld'])) echo '<script type="application/ld+json">' . json_encode($o['ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    }
    echo '<script>document.documentElement.classList.add("js")</script><link rel="stylesheet" href="style.css?v=' . filemtime(__DIR__ . '/style.css') . '"></head><body><div id="prog"></div>';
    if (!$noindex) ticker();
    echo '<header class="top"><div class="wrap top__row"><a class="brand" href="index.php"><img src="assets/logo.png" width="46" height="46" alt="لوگوی ' . e(SITE_NAME) . '"><span>' . e(SITE_NAME) . '</span></a>';
    echo '<form action="index.php" role="search"><input type="search" name="q" value="' . e($_GET['q'] ?? '') . '" placeholder="جستجو در اخبار" aria-label="جستجو در اخبار"></form></div>';
    if (!$noindex) {
        $home = basename($_SERVER['SCRIPT_NAME']) === 'index.php' && !array_intersect_key($_GET, ['q' => 1, 'c' => 1, 'all' => 1, 'p' => 1]);
        echo '<nav class="wrap chips" aria-label="دسته‌بندی‌ها"><a href="index.php">صفحه اصلی</a>';
        foreach (nav_cats() as $c) echo '<a href="' . ($home ? '' : 'index.php') . '#' . cat_id($c) . '">' . e($c) . '</a>';
        echo '</nav>';
    }
    echo '</header><main class="wrap" id="main">';
}

function ticker(): void {
    $rows = db()->query('SELECT id, title FROM news WHERE published=1 ORDER BY created_at DESC LIMIT 10')->fetchAll();
    if (!$rows) return;
    $items = '';
    foreach ($rows as $r) $items .= '<a href="news.php?id=' . (int)$r['id'] . '">' . e($r['title']) . '</a>';
    echo '<div class="ticker" role="marquee" aria-label="آخرین خبرها"><span class="ticker__l"><i></i>خبر فوری</span><div class="tk"><div class="tk__t"><div class="tk__c">' . $items . '</div><div class="tk__c" aria-hidden="true">' . $items . '</div></div></div></div>';
}

function foot(): void {
    $ig = conf('instagram');
    $handle = '@' . trim((string)parse_url($ig, PHP_URL_PATH), '/');
    echo '</main><footer class="foot"><div class="wrap foot__g"><div><a class="brand" href="index.php"><img src="assets/logo.png" width="46" height="46" alt=""><span>' . e(SITE_NAME) . '</span></a><p>' . nl2br(e(conf('about'))) . '</p></div>';
    echo '<div><h4>دسته‌ها</h4><ul>';
    foreach (nav_cats() as $c)
        echo '<li><a href="index.php#' . cat_id($c) . '">' . e($c) . '</a></li>';
    echo '</ul></div><div><h4>ما را دنبال کنید</h4><a class="ig" href="' . e($ig) . '" target="_blank" rel="noopener me"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor"/></svg><span dir="ltr">' . e($handle) . '</span></a></div></div>';
    echo '<div class="foot__b wrap"><span>© ' . jyear() . ' ' . e(SITE_NAME) . '</span></div></footer>';
    echo '<button id="up" type="button" aria-label="بازگشت به بالا">↑</button><script src="app.js?v=' . filemtime(__DIR__ . '/app.js') . '" defer></script></body></html>';
}

function card(array $n, int $i = 0): string {
    $u = 'news.php?id=' . (int)$n['id'];
    $m = $n['image'] ? '<img src="uploads/' . e($n['image']) . '" alt="' . e($n['title']) . '" loading="lazy" width="640" height="400">' : ph($n['category']);
    $v = !empty($n['video']) ? '<span class="vb">ویدیو</span>' : '';
    return '<article class="card" data-r style="--i:' . $i . ';--c:' . pal($n['category']) . '"><a class="card__m" href="' . $u . '" tabindex="-1" aria-hidden="true">' . $m . $v . '</a>'
        . '<div class="card__b"><a class="tag" href="index.php?c=' . urlencode($n['category']) . '">' . e($n['category']) . '</a>'
        . '<h3><a href="' . $u . '">' . e($n['title']) . '</a></h3><p class="lead">' . e($n['lead']) . '</p>'
        . '<p class="meta"><time datetime="' . date('c', (int)$n['created_at']) . '">' . jdate((int)$n['created_at']) . '</time><span>' . fa(read_min($n)) . ' دقیقه مطالعه</span></p></div></article>';
}
