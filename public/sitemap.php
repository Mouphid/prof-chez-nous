<?php
/**
 * Plan du site (sitemap XML) généré dynamiquement.
 * Accessible via https://joie-enseignante.com/sitemap.xml (voir .htaccess).
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/xml; charset=UTF-8');

/** Date de dernière modification d'un fichier PHP de page (format sitemap). */
function sitemap_filemod(string $relative): ?string
{
    $path = __DIR__ . '/' . ltrim($relative, '/');
    if (!is_file($path)) {
        return null;
    }
    return date('Y-m-d', filemtime($path));
}

// ─── Pages fixes ────────────────────────────────────────────
$static_pages = [
    ['loc' => SITE_URL . '/',                     'file' => 'index.php',                'priority' => '1.0'],
    ['loc' => SITE_URL . '/publications.php',     'file' => 'publications.php',         'priority' => '0.9'],
    ['loc' => SITE_URL . '/cours.php',            'file' => 'cours.php',                'priority' => '0.9'],
    ['loc' => SITE_URL . '/biography.php',        'file' => 'biography.php',            'priority' => '0.8'],
    ['loc' => SITE_URL . '/about.php',            'file' => 'about.php',                'priority' => '0.7'],
    ['loc' => SITE_URL . '/contact.php',          'file' => 'contact.php',              'priority' => '0.6'],
    ['loc' => SITE_URL . '/mentions-legales.php', 'file' => 'mentions-legales.php',     'priority' => '0.4'],
    ['loc' => SITE_URL . '/conditions-utilisation.php', 'file' => 'conditions-utilisation.php', 'priority' => '0.4'],
    ['loc' => SITE_URL . '/conditions-vente.php', 'file' => 'conditions-vente.php',     'priority' => '0.4'],
    ['loc' => SITE_URL . '/confidentialite.php',  'file' => 'confidentialite.php',      'priority' => '0.4'],
];

$urls = [];
foreach ($static_pages as $p) {
    $urls[] = [
        'loc'      => $p['loc'],
        'lastmod'  => sitemap_filemod($p['file']),
        'priority' => $p['priority'],
    ];
}

// ─── Articles publiés ───────────────────────────────────────
$latest_post_date = null;
$posts = $pdo->query("
    SELECT id_post, updated_at, created_at, published_at
    FROM posts
    WHERE status = 'published' OR (status = 'scheduled' AND published_at <= NOW())
    ORDER BY created_at DESC
")->fetchAll();

foreach ($posts as $p) {
    $date = $p['updated_at'] ?: ($p['published_at'] ?: $p['created_at']);
    if ($latest_post_date === null || strtotime($date) > strtotime($latest_post_date)) {
        $latest_post_date = $date;
    }
    $urls[] = [
        'loc'      => SITE_URL . '/post.php?id=' . (int)$p['id_post'],
        'lastmod'  => date('Y-m-d', strtotime($date)),
        'priority' => '0.8',
    ];
}

// La page d'accueil reprend la date du dernier article publié.
if ($latest_post_date !== null) {
    $urls[0]['lastmod'] = date('Y-m-d', strtotime($latest_post_date));
}

// ─── Cours publiés ──────────────────────────────────────────
try {
    $courses = $pdo->query("
        SELECT id_course, updated_at, created_at
        FROM courses
        WHERE status = 'published'
        ORDER BY id_course DESC
    ")->fetchAll();
    foreach ($courses as $cr) {
        $urls[] = [
            'loc'      => SITE_URL . '/course.php?id=' . (int)$cr['id_course'],
            'lastmod'  => date('Y-m-d', strtotime($cr['updated_at'] ?: $cr['created_at'])),
            'priority' => '0.8',
        ];
    }
} catch (Throwable $e) {
    // Table absente si non initialisée
}

// ─── Rubriques (catégories non vides uniquement) ────────────
$cats = $pdo->query("
    SELECT c.id_category
    FROM categories c
    WHERE EXISTS (
        SELECT 1 FROM posts p
        WHERE p.id_category = c.id_category
          AND (p.status = 'published' OR (p.status = 'scheduled' AND p.published_at <= NOW()))
    )
    ORDER BY c.name
")->fetchAll();
foreach ($cats as $c) {
    $urls[] = [
        'loc'      => SITE_URL . '/category.php?id=' . (int)$c['id_category'],
        'priority' => '0.6',
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
    <url>
        <loc><?= htmlspecialchars($u['loc'], ENT_XML1) ?></loc>
<?php if (!empty($u['lastmod'])): ?>
        <lastmod><?= $u['lastmod'] ?></lastmod>
<?php endif; ?>
        <priority><?= $u['priority'] ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
