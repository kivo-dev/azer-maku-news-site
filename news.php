<?php
require __DIR__ . '/inc.php';
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM news WHERE id=?'); $st->execute([$id]);
$n = $st->fetch();
if (!$n || (!$n['published'] && empty($_SESSION['admin']))) {
    http_response_code(404);
    head('خبر پیدا نشد', '', true);
    echo '<p class="empty">این خبر وجود ندارد. <a href="index.php">بازگشت به صفحه اصلی</a></p>';
    foot(); exit;
}
if ($n['published']) db()->prepare('UPDATE news SET views = views + 1 WHERE id=?')->execute([$id]);

$url = abs_url('news.php?id=' . $id);
$img = $n['image'] ? abs_url('uploads/' . $n['image']) : abs_url('assets/og.jpg');
$org = ['@type' => 'NewsMediaOrganization', 'name' => SITE_NAME, 'url' => abs_url(), 'logo' => ['@type' => 'ImageObject', 'url' => abs_url('assets/logo.png')]];
head($n['title'], $n['lead'], !$n['published'], ['canonical' => $url, 'image' => $img, 'type' => 'article', 'ld' => ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'NewsArticle', 'headline' => mb_substr($n['title'], 0, 110), 'description' => $n['lead'], 'image' => [$img], 'inLanguage' => 'fa',
     'datePublished' => date('c', (int)$n['created_at']), 'dateModified' => date('c', (int)$n['created_at']), 'articleSection' => $n['category'],
     'mainEntityOfPage' => $url, 'author' => $org, 'publisher' => $org],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => abs_url()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $n['category'], 'item' => abs_url('index.php?c=' . urlencode($n['category']))],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $n['title']]]],
]]]);

$paras = array_filter(array_map('trim', preg_split('/\R{2,}/', $n['body'])));
echo '<article class="story" style="--c:' . pal($n['category']) . '">';
if (!$n['published']) echo '<p class="draft">پیش‌نویس؛ فقط مدیر آن را می‌بیند.</p>';
echo '<nav class="crumb" aria-label="مسیر"><a href="index.php">خانه</a><span>/</span><a href="index.php?c=' . urlencode($n['category']) . '">' . e($n['category']) . '</a></nav>';
echo '<h1>' . e($n['title']) . '</h1><p class="meta"><time datetime="' . date('c', (int)$n['created_at']) . '">' . jdate((int)$n['created_at']) . '، ' . jtime((int)$n['created_at']) . '</time><span>' . fa(read_min($n)) . ' دقیقه مطالعه</span><span>' . fa((int)$n['views'] + 1) . ' بازدید</span></p>';
if ($n['image']) echo '<figure><img src="uploads/' . e($n['image']) . '" alt="' . e($n['title']) . '" width="1200" height="700" fetchpriority="high"></figure>';
if (!empty($n['video'])) echo '<video controls playsinline preload="metadata" src="uploads/' . e($n['video']) . '"></video>';
echo '<p class="story__lead">' . e($n['lead']) . '</p><div class="story__body">';
foreach ($paras as $p) echo '<p>' . nl2br(e($p)) . '</p>';
echo '</div><p class="share"><b>اشتراک‌گذاری:</b>'
   . '<a href="https://t.me/share/url?url=' . rawurlencode($url) . '&amp;text=' . rawurlencode($n['title']) . '" target="_blank" rel="noopener">تلگرام</a>'
   . '<a href="https://wa.me/?text=' . rawurlencode($n['title'] . ' ' . $url) . '" target="_blank" rel="noopener">واتس‌اپ</a>'
   . '<a href="https://x.com/intent/tweet?url=' . rawurlencode($url) . '&amp;text=' . rawurlencode($n['title']) . '" target="_blank" rel="noopener">ایکس</a></p></article>';

$st = db()->prepare('SELECT * FROM news WHERE published=1 AND category=? AND id<>? ORDER BY created_at DESC LIMIT 3');
$st->execute([$n['category'], $id]);
$rel = $st->fetchAll();
if ($rel) {
    echo '<section><header class="sec" data-r style="--c:' . pal($n['category']) . '"><h2>بیشتر بخوانید</h2></header><div class="grid">';
    foreach ($rel as $i => $r) echo card($r, $i);
    echo '</div></section>';
}
foot();
