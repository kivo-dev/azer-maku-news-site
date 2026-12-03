<?php
require __DIR__ . '/inc.php';
$q = trim((string)($_GET['q'] ?? ''));
$c = trim((string)($_GET['c'] ?? ''));
$all = isset($_GET['all']);
$p = max(1, (int)($_GET['p'] ?? 1));

/* ---------- حالت فهرست: دسته، جستجو، آرشیو ---------- */
if ($q !== '' || $c !== '' || $all || $p > 1) {
    $where = 'published=1'; $args = [];
    if ($c !== '') { $where .= ' AND category=?'; $args[] = $c; }
    if ($q !== '') { $where .= ' AND (title LIKE ? OR lead LIKE ? OR body LIKE ?)'; $l = '%' . $q . '%'; array_push($args, $l, $l, $l); }
    $st = db()->prepare("SELECT COUNT(*) FROM news WHERE $where"); $st->execute($args);
    $pages = max(1, (int)ceil((int)$st->fetchColumn() / PER_PAGE));
    $p = min($p, $pages);
    $st = db()->prepare("SELECT * FROM news WHERE $where ORDER BY created_at DESC, id DESC LIMIT " . PER_PAGE . ' OFFSET ' . (($p - 1) * PER_PAGE));
    $st->execute($args);
    $rows = $st->fetchAll();
    $title = $q !== '' ? 'نتایج جستجو برای «' . $q . '»' : ($c !== '' ? 'اخبار ' . $c : 'آرشیو اخبار');
    $canon = abs_url('index.php' . ($c !== '' ? '?c=' . urlencode($c) : ($all ? '?all=1' : '')) . ($p > 1 ? ($c !== '' || $all ? '&' : '?') . 'p=' . $p : ''));
    head($title . ($p > 1 ? ' - صفحه ' . fa($p) : ''), $c !== '' ? "آخرین اخبار $c در " . SITE_NAME : '', $q !== '', ['canonical' => $canon]);
    echo '<header class="sec sec--page" style="--c:' . ($c !== '' ? pal($c) : '#0f8a86') . '"><h1>' . e($title) . '</h1></header>';
    if (!$rows) echo '<p class="empty">خبری پیدا نشد. <a href="index.php">بازگشت به صفحه اصلی</a></p>';
    else { echo '<div class="grid">'; foreach ($rows as $i => $n) echo card($n, $i); echo '</div>'; }
    if ($pages > 1) {
        $b = 'index.php?' . ($c !== '' ? 'c=' . urlencode($c) . '&' : '') . ($q !== '' ? 'q=' . urlencode($q) . '&' : '') . ($all ? 'all=1&' : '');
        echo '<nav class="pager" aria-label="صفحه‌بندی">';
        if ($p > 1) echo '<a href="' . $b . 'p=' . ($p - 1) . '" rel="prev">صفحه قبل</a>';
        echo '<span>صفحه ' . fa($p) . ' از ' . fa($pages) . '</span>';
        if ($p < $pages) echo '<a href="' . $b . 'p=' . ($p + 1) . '" rel="next">صفحه بعد</a>';
        echo '</nav>';
    }
    foot(); exit;
}

/* ---------- صفحه اصلی ---------- */
$top = db()->query('SELECT * FROM news WHERE published=1 ORDER BY featured DESC, created_at DESC LIMIT 5')->fetchAll();
$ids = $top ? implode(',', array_map('intval', array_column($top, 'id'))) : '0';
$latest = db()->query("SELECT * FROM news WHERE published=1 AND id NOT IN ($ids) ORDER BY created_at DESC LIMIT 9")->fetchAll();
$popular = db()->query('SELECT id, title, category FROM news WHERE published=1 ORDER BY views DESC LIMIT 5')->fetchAll();
$cats = nav_cats();

$org = abs_url('#org');
head('', '', false, ['canonical' => abs_url(), 'ld' => ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'NewsMediaOrganization', '@id' => $org, 'name' => SITE_NAME, 'url' => abs_url(), 'logo' => ['@type' => 'ImageObject', 'url' => abs_url('assets/logo.png')], 'sameAs' => [conf('instagram')]],
    ['@type' => 'WebSite', 'name' => SITE_NAME, 'url' => abs_url(), 'inLanguage' => 'fa', 'publisher' => ['@id' => $org],
     'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('index.php?q={search_term_string}'), 'query-input' => 'required name=search_term_string']],
]]]);
echo '<h1 class="sr">' . e(SITE_NAME) . ' | آخرین اخبار</h1>';

if (!$top) {
    echo '<section class="empty-state"><h2>هنوز خبری منتشر نشده است</h2><p>اولین خبر را از پنل مدیریت ثبت کنید.</p></section>';
    foot(); exit;
}

/* کاور: یک خبر بزرگ و چهار خبر کنار آن */
$h = array_shift($top);
$hm = $h['image'] ? '<img src="uploads/' . e($h['image']) . '" alt="' . e($h['title']) . '" width="1200" height="700" fetchpriority="high">' : ph($h['category']);
echo '<section class="cover" aria-label="خبرهای برگزیده"><article class="cover__main" style="--c:' . pal($h['category']) . '">'
   . '<a class="cover__m" href="news.php?id=' . (int)$h['id'] . '" tabindex="-1" aria-hidden="true">' . $hm . '</a>'
   . '<div class="cover__o"><a class="tag" href="index.php?c=' . urlencode($h['category']) . '">' . e($h['category']) . '</a>'
   . '<h2><a href="news.php?id=' . (int)$h['id'] . '">' . e($h['title']) . '</a></h2><p>' . e($h['lead']) . '</p>'
   . '<p class="meta"><time datetime="' . date('c', (int)$h['created_at']) . '">' . jdate((int)$h['created_at']) . '، ' . jtime((int)$h['created_at']) . '</time></p></div></article><div class="cover__side">';
foreach ($top as $i => $n) {
    $m = $n['image'] ? '<img src="uploads/' . e($n['image']) . '" alt="' . e($n['title']) . '" loading="lazy" width="320" height="220">' : ph($n['category']);
    echo '<article class="mini" data-r style="--i:' . $i . ';--c:' . pal($n['category']) . '"><a class="mini__m" href="news.php?id=' . (int)$n['id'] . '" tabindex="-1" aria-hidden="true">' . $m . '</a><div>'
       . '<a class="tag" href="index.php?c=' . urlencode($n['category']) . '">' . e($n['category']) . '</a><h3><a href="news.php?id=' . (int)$n['id'] . '">' . e($n['title']) . '</a></h3>'
       . '<p class="meta">' . jdate((int)$n['created_at']) . '</p></div></article>';
}
echo '</div></section>';

if ($latest) {
    echo '<section><header class="sec" data-r><h2>آخرین اخبار</h2><a class="more" href="index.php?all=1">آرشیو اخبار</a></header><div class="grid">';
    foreach ($latest as $i => $n) echo card($n, $i % 3);
    echo '</div></section>';
}

if ($popular) {
    echo '<section class="band" aria-label="پربازدیدترین‌ها"><div class="wrap"><header class="sec sec--dark" data-r><h2>پربازدیدترین‌ها</h2></header><ol class="rank">';
    foreach ($popular as $i => $n)
        echo '<li data-r style="--i:' . $i . '"><span class="rank__n">' . fa($i + 1) . '</span><a href="news.php?id=' . (int)$n['id'] . '">' . e($n['title']) . '</a><small>' . e($n['category']) . '</small></li>';
    echo '</ol></div></section>';
}

foreach ($cats as $cat) {
    $st = db()->prepare('SELECT * FROM news WHERE published=1 AND category=? ORDER BY created_at DESC LIMIT 4'); $st->execute([$cat]);
    $rows = $st->fetchAll();
    if (!$rows) continue;
    echo '<section class="catsec" id="' . cat_id($cat) . '"><header class="sec" data-r style="--c:' . pal($cat) . '"><h2>' . e($cat) . '</h2><a class="more" href="index.php?c=' . urlencode($cat) . '">همه خبرهای ' . e($cat) . '</a></header><div class="row">';
    foreach ($rows as $i => $n) echo card($n, $i);
    echo '</div></section>';
}
foot();
