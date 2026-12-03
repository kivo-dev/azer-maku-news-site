<?php
require __DIR__ . '/inc.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
echo '<url><loc>' . e(abs_url()) . '</loc><changefreq>hourly</changefreq><priority>1.0</priority></url>';
foreach (db()->query('SELECT category FROM news WHERE published=1 GROUP BY category')->fetchAll(PDO::FETCH_COLUMN) as $c)
    echo '<url><loc>' . e(abs_url('index.php?c=' . urlencode($c))) . '</loc><changefreq>daily</changefreq><priority>0.6</priority></url>';
foreach (db()->query('SELECT id, created_at FROM news WHERE published=1 ORDER BY created_at DESC LIMIT 5000') as $n)
    echo '<url><loc>' . e(abs_url('news.php?id=' . (int)$n['id'])) . '</loc><lastmod>' . date('c', (int)$n['created_at']) . '</lastmod><priority>0.8</priority></url>';
echo '</urlset>';
