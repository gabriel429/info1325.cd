<?php
// Page affichée pour toute adresse introuvable (ErrorDocument 404 dans .htaccess)
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once __DIR__ . '/csrf_helper.php';

http_response_code(404);

$SKIP_PAGE_TITLE = true;
$pageTitle = 'Page introuvable | SN1325';
$pageDescription = "La page demandée n'existe pas ou a été déplacée.";
$pageNoIndex = true;
$pageUrl = URL_404;

$notFoundLinks = [
    ['url' => URL_ACCUEIL, 'icon' => 'fa-home', 'label' => 'Accueil', 'text' => 'Revenir à la page principale du site.'],
    ['url' => URL_ACTUALITES, 'icon' => 'fa-newspaper-o', 'label' => 'Actualités', 'text' => 'Les dernières activités du Secrétariat.'],
    ['url' => URL_DOCUMENTATION, 'icon' => 'fa-file-text-o', 'label' => 'Documentation', 'text' => "Rapports et plans d'action nationaux."],
    ['url' => URL_CONTACT, 'icon' => 'fa-envelope-o', 'label' => 'Contact', 'text' => 'Écrire au Secrétariat.'],
];

require_once $headerPath;
?>

<section class="site-page-hero">
    <div class="container">
        <div class="site-page-heading">
            <span>Erreur 404</span>
            <h1>Page introuvable</h1>
            <p class="lead">L'adresse demandée n'existe pas ou a été déplacée. Les liens ci-dessous vous ramènent vers les principales rubriques du site.</p>
        </div>
    </div>
</section>

<section class="section not-found-area">
    <div class="container">
        <div class="row">
            <?php foreach ($notFoundLinks as $link): ?>
            <div class="col-lg-3 col-md-6 col-12">
                <a class="not-found-card" href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa <?= $link['icon'] ?>" aria-hidden="true"></i>
                    <strong><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($link['text'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<style>
.not-found-area { padding: 48px 0 64px; }
.not-found-card {
    display: flex; flex-direction: column; gap: 6px; height: 100%;
    padding: 24px; margin-bottom: 24px;
    background: #fff; border: 1px solid #e3e8ef; border-radius: 12px;
    color: #5a6575; text-decoration: none;
    transition: border-color .2s, box-shadow .2s, transform .2s;
}
.not-found-card:hover, .not-found-card:focus {
    border-color: #164e87; box-shadow: 0 10px 24px rgba(15, 39, 66, .08);
    transform: translateY(-2px); color: #5a6575; text-decoration: none;
}
.not-found-card i {
    width: 44px; height: 44px; line-height: 44px; text-align: center;
    border-radius: 10px; background: #e7eef7; color: #164e87; font-size: 20px;
}
.not-found-card strong { color: #0f2742; font-family: 'Poppins', sans-serif; font-size: 17px; margin-top: 6px; }
.not-found-card span { font-size: 14px; line-height: 1.5; }
</style>

<?php require_once $footerPath; ?>
