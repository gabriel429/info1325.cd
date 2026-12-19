<?php
// Plan du site XML généré à partir de la base (servi à l'adresse /sitemap.xml via .htaccess)
require_once __DIR__ . '/configUrl.php';
require_once __DIR__ . '/defConstLiens.php';

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'info1325.cd'));
$origin = preg_match('/(^|\.)info1325\.cd$/', $host)
    ? 'https://info1325.cd'
    : 'http://' . $host . rtrim(BASE_URL, '/');

$today = date('Y-m-d');
$urls = [
    ['/', $today, 'daily', '1.0'],
    ['/actualites/', $today, 'daily', '0.9'],
    ['/pagesweb/resolution/', null, 'monthly', '0.8'],
    ['/pagesweb/secretariat/', null, 'monthly', '0.8'],
    ['/pagesweb/axes/', null, 'monthly', '0.8'],
];
foreach (['participation', 'prevention', 'protection', 'relevement', 'gestion'] as $axe) {
    $urls[] = ['/pagesweb/axes/?axe=' . $axe, null, 'monthly', '0.7'];
}
$urls[] = ['/pagesweb/documentation/', null, 'weekly', '0.8'];
$urls[] = ['/pagesweb/gallery/', null, 'weekly', '0.6'];
$urls[] = ['/pagesweb/contact/', null, 'yearly', '0.5'];

// Articles publiés
try {
    require_once $dateDbConnect; // fournit $pdo
    if (isset($pdo) && $pdo instanceof PDO) {
        $rows = $pdo->query("SELECT * FROM actualites WHERE statut = 'publie' AND slug IS NOT NULL AND slug <> '' ORDER BY date_pub DESC, id DESC")
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $dates = array_filter([(string)($row['updated_at'] ?? ''), (string)($row['date_pub'] ?? '')]);
            $lastmod = null;
            foreach ($dates as $d) {
                $ts = strtotime($d);
                if ($ts !== false && $ts > 0) { $lastmod = date('Y-m-d', $ts); break; }
            }
            $urls[] = ['/actualites/' . rawurlencode((string)$row['slug']), $lastmod, 'monthly', '0.7'];
        }
    }
} catch (Throwable $e) {
    error_log('sitemap: ' . $e->getMessage());
}

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $lastmod, $freq, $prio]) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($origin . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if ($lastmod) echo "    <lastmod>$lastmod</lastmod>\n";
    echo "    <changefreq>$freq</changefreq>\n";
    echo "    <priority>$prio</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
