<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$publication = null;
try {
    $db = getDatabaseConnection();
    $stmt = $db->prepare("SELECT title, category, summary, content, image_path, published_at FROM publications WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([trim((string)($_GET['slug'] ?? ''))]);
    $publication = $stmt->fetch() ?: null;
} catch (Throwable $e) {
    error_log('MHDP publication page error: ' . $e->getMessage());
}
if (!$publication) { http_response_code(404); }
$image = '';
if ($publication && !empty($publication['image_path'])) {
    $candidate = (string)$publication['image_path'];
    if (strpos($candidate, '..') === false && is_file(__DIR__ . '/' . $candidate)) $image = $candidate;
}
$categoryLabels = ['realisation' => 'Réalisation', 'projet' => 'Projet', 'actualite' => 'Actualité'];
$dateLabel = '';
if ($publication && !empty($publication['published_at'])) { $ts = strtotime((string)$publication['published_at']); if ($ts) $dateLabel = date('d/m/Y', $ts); }
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $publication ? e((string)$publication['title']) . ' | MHDP' : 'Publication introuvable | MHDP' ?></title>
<link rel="stylesheet" href="style.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<header class="site-header"><div class="container nav-wrap">
<a href="index.php" class="brand"><span class="brand-mark"><img src="images/logo-mhdp.png" alt="Logo officiel de MHDP" class="brand-logo"></span><span class="brand-text"><strong>MHDP</strong><small>MISSION POUR LA DIGNITÉ HUMAINE ET LA PROTECTION</small></span></a>
<nav class="main-nav"><a href="index.php#about">À propos</a><a href="index.php#projects">Nos actions</a><a href="index.php#stories">Actualités</a><a href="index.php#contact">Contact</a></nav>
</div></header>
<main class="publication-page"><div class="container"><article class="publication-article">
<a class="publication-back" href="index.php#<?= $publication && $publication['category'] === 'actualite' ? 'stories' : 'projects' ?>">← Retour au site MHDP</a>
<?php if ($publication): ?>
<div class="public-publication-category"><?= e($categoryLabels[$publication['category']] ?? 'Publication') ?><?= $dateLabel ? ' · ' . e($dateLabel) : '' ?></div>
<h1><?= e((string)$publication['title']) ?></h1>
<?php if (!empty($publication['summary'])): ?><p class="publication-lead"><?= e((string)$publication['summary']) ?></p><?php endif; ?>
<?php if ($image): ?><img class="publication-cover" src="<?= e($image) ?>" alt="<?= e((string)$publication['title']) ?>"><?php endif; ?>
<div class="publication-content"><?= nl2br(e((string)$publication['content'])) ?></div>
<?php else: ?>
<h1>Publication introuvable</h1><p class="publication-lead">Cette publication n'existe pas ou n'est plus disponible.</p>
<?php endif; ?>
</article></div></main>
<footer class="footer"><div class="container footer-bottom"><span>© <?= date('Y') ?> MHDP. Tous droits réservés.</span><a href="index.php">Retour à l'accueil</a></div></footer>
</body></html>
