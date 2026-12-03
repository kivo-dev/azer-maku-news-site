<?php
require __DIR__ . '/inc.php';

function go(string $to = 'admin.php'): void { header('Location: ' . $to); exit; }
function flash(?string $m = null): ?string {
    if ($m !== null) { $_SESSION['flash'] = $m; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }

function save_image(array $f): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) throw new RuntimeException('تصویر نامعتبر است یا از ۳ مگابایت بیشتر است.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('فقط تصویر JPG، PNG یا WebP مجاز است.');
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('ذخیره تصویر انجام نشد؛ دسترسی پوشه uploads را بررسی کنید.');
    return $name;
}
function drop_image(?string $name): void {
    if ($name) @unlink(__DIR__ . '/uploads/' . basename($name));
}

function save_video(array $f): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('حجم ویدیو از محدودیت سرور بیشتر است.');
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('آپلود ویدیو ناموفق بود؛ دوباره تلاش کنید.');
    if ($f['size'] > 64 * 1024 * 1024) throw new RuntimeException('حداکثر حجم ویدیو ۶۴ مگابایت است.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('فقط ویدیوی MP4 یا WebM مجاز است.');
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('ذخیره ویدیو انجام نشد؛ دسترسی پوشه uploads را بررسی کنید.');
    return $name;
}

$hash = setting('admin_hash');
$err = '';

// --- اولین اجرا: تعیین رمز مدیر ---
if (!$hash) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $a = (string)($_POST['pw'] ?? ''); $b = (string)($_POST['pw2'] ?? '');
        if (mb_strlen($a) < 8) $err = 'رمز باید حداقل ۸ کاراکتر باشد.';
        elseif ($a !== $b) $err = 'دو رمز یکسان نیستند.';
        else { set_setting('admin_hash', password_hash($a, PASSWORD_DEFAULT)); session_regenerate_id(true); $_SESSION['admin'] = true; go(); }
    }
    head('تعیین رمز مدیر', '', true);
    echo '<form class="box" method="post"><h1>تعیین رمز مدیر</h1><p class="meta">این رمز را فقط یک بار می‌سازید و با آن وارد پنل می‌شوید.</p>';
    if ($err) echo '<p class="err">' . e($err) . '</p>';
    echo csrf_field() . '<label>رمز<input type="password" name="pw" required minlength="8" autofocus></label><label>تکرار رمز<input type="password" name="pw2" required minlength="8"></label><button>ذخیره و ورود</button></form>';
    foot(); exit;
}

// --- ورود ---
if (empty($_SESSION['admin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if ((int)setting('lock_until') > time()) $err = 'تلاش ناموفق زیاد بود؛ ۱۵ دقیقه بعد دوباره امتحان کنید.';
        elseif (password_verify((string)($_POST['pw'] ?? ''), $hash)) { set_setting('fails', '0'); session_regenerate_id(true); $_SESSION['admin'] = true; go(); }
        else {
            $f = (int)setting('fails') + 1;
            if ($f >= 5) { set_setting('lock_until', (string)(time() + 900)); $f = 0; }
            set_setting('fails', (string)$f); usleep(400000); $err = 'رمز اشتباه است.';
        }
    }
    head('ورود مدیر', '', true);
    echo '<form class="box" method="post"><h1>ورود مدیر</h1>';
    if ($err) echo '<p class="err">' . e($err) . '</p>';
    echo csrf_field() . '<label>رمز<input type="password" name="pw" required autofocus></label><button>ورود</button></form>';
    foot(); exit;
}

// --- عملیات ---
$a = $_GET['a'] ?? '';
$view = $a === 'edit' ? 'form' : ($a === 'settings' ? 'settings' : 'list');
$row = ['id' => 0, 'title' => '', 'lead' => '', 'body' => '', 'category' => '', 'image' => '', 'video' => '', 'featured' => 0, 'published' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('حجم فایل‌ها از محدودیت سرور بیشتر بود و چیزی ذخیره نشد. ویدیو را کوچک‌تر کنید.'); go(); }
    check_csrf();
    $do = $_POST['do'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($do === 'logout') { $_SESSION = []; session_destroy(); go(); }
    if ($do === 'settings') {
        foreach (['site_desc' => 300, 'about' => 400, 'instagram' => 200] as $k => $max) set_setting($k, mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max));
        if (!preg_match('#^https://#', (string)setting('instagram'))) set_setting('instagram', '');
        flash('تنظیمات ذخیره شد.'); go('admin.php?a=settings');
    }
    if ($do === 'toggle') { db()->prepare('UPDATE news SET published = 1 - published WHERE id=?')->execute([$id]); go(); }
    if ($do === 'delete') {
        $st = db()->prepare('SELECT image, video FROM news WHERE id=?'); $st->execute([$id]);
        if ($old = $st->fetch()) { drop_image($old['image']); drop_image($old['video']); db()->prepare('DELETE FROM news WHERE id=?')->execute([$id]); flash('خبر حذف شد.'); }
        go();
    }
    if ($do === 'save') {
        $row = ['id' => $id, 'title' => trim((string)$_POST['title']), 'lead' => trim((string)$_POST['lead']), 'body' => trim((string)$_POST['body']),
                'category' => trim((string)$_POST['category']) ?: 'عمومی', 'image' => (string)($_POST['old_image'] ?? ''), 'video' => (string)($_POST['old_video'] ?? ''), 'featured' => isset($_POST['featured']) ? 1 : 0, 'published' => isset($_POST['published']) ? 1 : 0];
        try {
            if ($row['title'] === '' || $row['lead'] === '' || $row['body'] === '') throw new RuntimeException('تیتر، لید و متن خبر الزامی هستند.');
            if (mb_strlen($row['title']) > 250 || mb_strlen($row['lead']) > 500 || mb_strlen($row['category']) > 40) throw new RuntimeException('طول تیتر، لید یا دسته بیش از حد مجاز است.');
            $new = save_image($_FILES['image'] ?? []);
            if ($new) { drop_image($row['image']); $row['image'] = $new; }
            if (!empty($_POST['remove_image']) && !$new) { drop_image($row['image']); $row['image'] = ''; }
            $vnew = save_video($_FILES['video'] ?? []);
            if ($vnew) { drop_image($row['video']); $row['video'] = $vnew; }
            if (!empty($_POST['remove_video']) && !$vnew) { drop_image($row['video']); $row['video'] = ''; }
            if ($id) {
                db()->prepare('UPDATE news SET title=?, lead=?, body=?, category=?, image=?, video=?, published=?, featured=? WHERE id=?')
                    ->execute([$row['title'], $row['lead'], $row['body'], $row['category'], $row['image'] ?: null, $row['video'] ?: null, $row['published'], $row['featured'], $id]);
            } else {
                db()->prepare('INSERT INTO news (title, lead, body, category, image, video, published, featured, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$row['title'], $row['lead'], $row['body'], $row['category'], $row['image'] ?: null, $row['video'] ?: null, $row['published'], $row['featured'], time()]);
            }
            flash('خبر ذخیره شد.'); go();
        } catch (RuntimeException $ex) { $err = $ex->getMessage(); $view = 'form'; }
    }
} elseif ($view === 'form' && ($id = (int)($_GET['id'] ?? 0))) {
    $st = db()->prepare('SELECT * FROM news WHERE id=?'); $st->execute([$id]);
    $row = $st->fetch() ?: $row;
}

head('پنل مدیریت', '', true);
echo '<div class="bar"><h1>پنل مدیریت</h1><span><a class="btn" href="admin.php?a=edit">+ خبر جدید</a> <a href="admin.php?a=settings">تنظیمات سایت</a> <a href="index.php" target="_blank">مشاهده سایت</a> '
   . '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="do" value="logout"><button class="link">خروج</button></form></span></div>';
if ($m = flash()) echo '<p class="ok">' . e($m) . '</p>';
if ($err) echo '<p class="err">' . e($err) . '</p>';

if ($view === 'settings') {
    echo '<form class="box wide" method="post"><h2>تنظیمات سایت</h2>' . csrf_field() . '<input type="hidden" name="do" value="settings">'
       . '<label>توضیح سایت برای گوگل <small>(حداکثر ۳۰۰ کاراکتر)</small><textarea name="site_desc" rows="3" maxlength="300">' . e(conf('site_desc')) . '</textarea></label>'
       . '<label>متن «درباره» در فوتر<textarea name="about" rows="3" maxlength="400">' . e(conf('about')) . '</textarea></label>'
       . '<label>لینک اینستاگرام<input name="instagram" dir="ltr" maxlength="200" value="' . e(conf('instagram')) . '"></label>'
       . '<p><button>ذخیره تنظیمات</button> <a href="admin.php">بازگشت</a></p></form>';
} elseif ($view === 'form') {
    $cats = array_unique(array_merge(['اجتماعی', 'اقتصادی', 'ورزشی', 'فرهنگی', 'علم و فناوری', 'گردشگری'], db()->query('SELECT DISTINCT category FROM news')->fetchAll(PDO::FETCH_COLUMN)));
    echo '<form class="box wide" method="post" enctype="multipart/form-data"><h2>' . ($row['id'] ? 'ویرایش خبر' : 'خبر جدید') . '</h2>' . csrf_field()
       . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="hidden" name="old_image" value="' . e($row['image']) . '"><input type="hidden" name="old_video" value="' . e($row['video'] ?? '') . '">'
       . '<label>تیتر<input name="title" maxlength="250" required value="' . e($row['title']) . '"></label>'
       . '<label>دسته‌بندی<input name="category" list="cats" maxlength="40" value="' . e($row['category']) . '" placeholder="مثلاً ورزشی"></label><datalist id="cats">';
    foreach ($cats as $c) echo '<option value="' . e($c) . '">';
    echo '</datalist><label>لید (خلاصه کوتاه)<textarea name="lead" rows="3" maxlength="500" required>' . e($row['lead']) . '</textarea></label>'
       . '<label>متن خبر <small>(بین پاراگراف‌ها یک خط خالی بگذارید)</small><textarea name="body" rows="12" required>' . e($row['body']) . '</textarea></label>'
       . '<label>تصویر (اختیاری، JPG/PNG/WebP تا ۳ مگابایت)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>';
    if ($row['image']) echo '<p><img class="thumb" src="uploads/' . e($row['image']) . '" alt=""> <label class="chk"><input type="checkbox" name="remove_image" value="1"> حذف تصویر فعلی</label></p>';
    echo '<label>ویدیو (اختیاری، MP4 یا WebM تا ۶۴ مگابایت)<input type="file" name="video" accept="video/mp4,video/webm"></label>';
    if (!empty($row['video'])) echo '<p class="meta">ویدیوی فعلی: ' . e($row['video']) . ' &nbsp; <label class="chk"><input type="checkbox" name="remove_video" value="1"> حذف ویدیو</label></p>';
    echo '<label class="chk"><input type="checkbox" name="featured" value="1"' . (!empty($row['featured']) ? ' checked' : '') . '> خبر شاخص (در بخش بزرگ بالای صفحه اصلی)</label>';
    echo '<label class="chk"><input type="checkbox" name="published" value="1"' . ($row['published'] ? ' checked' : '') . '> منتشر شود</label>'
       . '<p><button>ذخیره خبر</button> <a href="admin.php">انصراف</a></p></form>';
} else {
    $all = db()->query('SELECT id, title, category, published, views, created_at FROM news ORDER BY created_at DESC, id DESC')->fetchAll();
    echo '<div class="tw"><table><tr><th>تیتر</th><th>دسته</th><th>تاریخ</th><th>بازدید</th><th>وضعیت</th><th></th></tr>';
    foreach ($all as $n) {
        $i = (int)$n['id'];
        echo '<tr><td><a href="news.php?id=' . $i . '" target="_blank">' . e($n['title']) . '</a></td><td>' . e($n['category']) . '</td><td>' . jdate((int)$n['created_at']) . '</td><td>' . fa((int)$n['views']) . '</td>'
           . '<td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="' . $i . '"><button class="pill ' . ($n['published'] ? 'on' : '') . '">' . ($n['published'] ? 'منتشرشده' : 'پیش‌نویس') . '</button></form></td>'
           . '<td><a href="admin.php?a=edit&id=' . $i . '">ویرایش</a> <form method="post" class="inline" onsubmit="return confirm(\'این خبر حذف شود؟\')">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $i . '"><button class="link danger">حذف</button></form></td></tr>';
    }
    echo '</table></div>';
    if (!$all) echo '<p class="empty">هنوز خبری ثبت نشده است.</p>';
}
foot();
