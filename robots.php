<?php
require __DIR__ . '/inc.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: /data/\nAllow: /\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
