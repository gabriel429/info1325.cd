<?php

require_once __DIR__ . '/session_bootstrap.php';



// 🔹 Inclusion des fichiers de configuration

require_once __DIR__ . '/../configUrl.php';

require_once __DIR__ . '/../defConstLiens.php';

require_once $dateDbConnect; // Fichier qui contient $pdo (connexion PDO)



// 🔒 Vérification de la session (protection)

if (!isset($_SESSION['user'])) {

    header('Location:' . URL_AUTHENTIFICATION);

    exit;

}

// Si l'utilisateur connecté a le rôle 'admin', rediriger vers le dashboard admin
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location:' . URL_ADMIN_DASHBOARD);
    exit;
}



$role = (string)($_SESSION['role'] ?? 'user');

$pageTitle  = 'Accueil';
$breadcrumb = [['label' => 'Accueil']];
$activePage = 'home';
require_once __DIR__ . '/admin_layout_top.php';
?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-house-door me-2" style="color:var(--accent)"></i>Bienvenue</h1>
        <p>Connecté en tant que <strong><?= htmlspecialchars((string)$_SESSION['user'], ENT_QUOTES, 'UTF-8') ?></strong>. Choisissez un espace de travail.</p>
    </div>
    <a href="<?= URL_ACCUEIL ?>" target="_blank" rel="noopener" class="btn btn-admin-primary">
        <i class="bi bi-globe2 me-1"></i> Voir le site public
    </a>
</div>

<div class="row g-3">
    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?= URL_ADDACTUALITES ?>" class="space-card">
            <span class="quick-card-icon"><i class="bi bi-newspaper"></i></span>
            <span>
                <strong>Actualités</strong>
                <small>Rédiger, illustrer et publier les articles du site.</small>
            </span>
        </a>
    </div>
    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?= URL_ADDDOCUMENTATIONS ?>" class="space-card">
            <span class="quick-card-icon"><i class="bi bi-file-earmark-text"></i></span>
            <span>
                <strong>Documentation</strong>
                <small>Ajouter des rapports, plans d’action et textes de référence.</small>
            </span>
        </a>
    </div>
    <?php if (in_array($role, ['admin', 'slider'], true)): ?>
    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?= URL_MANAGE_SLIDER ?>" class="space-card">
            <span class="quick-card-icon"><i class="bi bi-images"></i></span>
            <span>
                <strong>Slider</strong>
                <small>Gérer les images défilantes de la page d’accueil.</small>
            </span>
        </a>
    </div>
    <?php endif; ?>
</div>

<style>
.space-card {
    display: flex;
    align-items: center;
    gap: 16px;
    height: 100%;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    color: var(--ink);
    text-decoration: none;
    transition: var(--transition);
}
.space-card .quick-card-icon { margin: 0; flex-shrink: 0; }
.space-card strong { display: block; font-family: var(--font-heading); font-size: 16px; color: var(--navy); }
.space-card small { display: block; margin-top: 2px; color: var(--muted); font-size: 13.5px; line-height: 1.5; }
.space-card:hover, .space-card:focus-visible { border-color: var(--primary); color: var(--ink); }
.space-card:hover .quick-card-icon { background: var(--primary); color: #fff; }
.space-card:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
</style>

<?php require_once __DIR__ . '/admin_layout_bottom.php'; ?>
