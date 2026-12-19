<?php
/**
 * admin_layout_top.php — Layout partagé pour toutes les pages d'administration.
 *
 * Variables attendues (définies AVANT l'include) :
 *   string $pageTitle   — Titre de la page (affiché dans <title> et topbar)
 *   array  $breadcrumb  — Optionnel : [['label'=>'Dashboard','url'=>URL_ADMIN_DASHBOARD], ['label'=>'Actualités']]
 *   string $activePage  — Optionnel : clé de la page active dans la sidebar (ex: 'actualites', 'dashboard')
 */

// Valeurs par défaut
$pageTitle   = $pageTitle   ?? 'Administration';
$breadcrumb  = $breadcrumb  ?? [];
$activePage  = $activePage  ?? '';

ini_set('default_charset', 'UTF-8');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// Lien actif helper
function sidebarActive(string $page, string $current): string {
    return $page === $current ? ' active' : '';
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — SN1325 Admin</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Poppins pour les titres, comme sur le site public -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= IMG_DIR ?>favicon.png">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* =============================================
           VARIABLES & RESET
        ============================================= */
        :root {
            /* Palette du site public (css/theme.css) */
            --navy:              #0f2742;
            --navy-deep:         #0a1c31;
            --primary:           #164e87;
            --primary-hover:     #0f3a66;
            --primary-soft:      #e7eef7;
            --gold:              #f2b84b;
            --ink:               #1d2430;
            --muted:             #5a6575;
            --border:            #e3e8ef;
            --font-heading:      'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;

            --sidebar-width:     260px;
            --sidebar-bg:        var(--navy);
            --sidebar-text:      #c3cfdc;
            --sidebar-hover-bg:  rgba(255,255,255,.06);
            --sidebar-active-bg: rgba(242,184,75,.12);
            --sidebar-active-cl: #ffffff;
            --sidebar-brand-bg:  var(--navy-deep);
            --topbar-height:     64px;
            --topbar-bg:         #ffffff;
            --topbar-border:     var(--border);
            --content-bg:        #f5f7fb;
            /* --accent reste le nom utilisé par les pages : il vaut désormais le bleu du site */
            --accent:            var(--primary);
            --accent-dark:       var(--primary-hover);
            --card-shadow:       0 1px 2px rgba(15,39,66,.06), 0 4px 14px rgba(15,39,66,.05);
            --transition:        all .25s ease;

            /* Bootstrap 5 : couleur primaire du site */
            --bs-primary:        #164e87;
            --bs-primary-rgb:    22, 78, 135;
            --bs-link-color:     #164e87;
            --bs-link-color-rgb: 22, 78, 135;
            --bs-link-hover-color: #0f3a66;
            --bs-link-hover-color-rgb: 15, 58, 102;
        }

        .btn-primary {
            --bs-btn-bg: var(--primary);
            --bs-btn-border-color: var(--primary);
            --bs-btn-hover-bg: var(--primary-hover);
            --bs-btn-hover-border-color: var(--primary-hover);
            --bs-btn-active-bg: var(--primary-hover);
            --bs-btn-active-border-color: var(--primary-hover);
            --bs-btn-disabled-bg: var(--primary);
            --bs-btn-disabled-border-color: var(--primary);
            --bs-btn-focus-shadow-rgb: 22, 78, 135;
        }
        .btn-outline-primary {
            --bs-btn-color: var(--primary);
            --bs-btn-border-color: var(--primary);
            --bs-btn-hover-bg: var(--primary);
            --bs-btn-hover-border-color: var(--primary);
            --bs-btn-active-bg: var(--primary-hover);
            --bs-btn-active-border-color: var(--primary-hover);
            --bs-btn-focus-shadow-rgb: 22, 78, 135;
        }
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        .page-link { color: var(--primary); }
        .active > .page-link, .page-link.active { background-color: var(--primary); border-color: var(--primary); }

        *, *::before, *::after { box-sizing: border-box; }

        body.admin-body {
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--content-bg);
            color: var(--ink);
            overflow-x: hidden;
        }

        .admin-body h1, .admin-body h2, .admin-body h3,
        .admin-body h4, .admin-body h5, .admin-body h6 {
            font-family: var(--font-heading);
            color: var(--navy);
        }

        /* =============================================
           SIDEBAR
        ============================================= */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            z-index: 1040;
            transition: var(--transition);
            overflow-y: auto;
            overflow-x: hidden;
        }

        /* Scrollbar sidebar */
        .admin-sidebar::-webkit-scrollbar { width: 4px; }
        .admin-sidebar::-webkit-scrollbar-track { background: transparent; }
        .admin-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,.15); border-radius: 2px; }

        /* Brand */
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 20px;
            height: var(--topbar-height);
            background: var(--sidebar-brand-bg);
            text-decoration: none;
            flex-shrink: 0;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }
        .sidebar-brand img {
            display: block;
            height: 44px;
            width: auto;
            max-width: 100%;
        }
        .sidebar-tag {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 14px 20px 2px;
            font: 600 11px/1.2 var(--font-heading);
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--gold);
        }
        .sidebar-tag::before {
            content: '';
            width: 18px;
            height: 2px;
            border-radius: 2px;
            background: var(--gold);
        }

        /* Navigation */
        .sidebar-nav {
            flex: 1;
            padding: 12px 0;
        }
        .sidebar-nav ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .nav-section-title {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #8fa3b8;
            padding: 16px 20px 6px;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 13.5px;
            border-radius: 0;
            transition: var(--transition);
            position: relative;
        }
        .sidebar-nav a:hover {
            background: var(--sidebar-hover-bg);
            color: #fff;
        }
        .sidebar-nav a.active {
            background: var(--sidebar-active-bg);
            color: var(--sidebar-active-cl);
            font-weight: 600;
        }
        .sidebar-nav a.active i { color: var(--gold); }
        .sidebar-nav a:focus-visible,
        .sidebar-footer a:focus-visible {
            outline: 2px solid var(--gold);
            outline-offset: -2px;
        }
        .sidebar-nav a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: var(--gold);
            border-radius: 0 2px 2px 0;
        }
        .sidebar-nav a i {
            font-size: 16px;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }

        /* Sidebar footer */
        .sidebar-footer {
            padding: 12px 0;
            border-top: 1px solid rgba(255,255,255,.07);
            flex-shrink: 0;
        }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 13.5px;
            transition: var(--transition);
        }
        .sidebar-footer a:hover { color: #fff; background: var(--sidebar-hover-bg); }
        .sidebar-footer a.logout-btn { color: #f4a3a3; }
        .sidebar-footer a.logout-btn:hover { background: rgba(244,163,163,.12); color: #ffc2c2; }
        .sidebar-footer a i { font-size: 16px; width: 20px; text-align: center; }

        /* =============================================
           MAIN AREA
        ============================================= */
        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: var(--transition);
        }

        /* Topbar */
        .admin-topbar {
            position: sticky;
            top: 0;
            z-index: 1030;
            height: var(--topbar-height);
            background: var(--topbar-bg);
            border-bottom: 1px solid var(--topbar-border);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        #sidebarToggle {
            background: none;
            border: none;
            padding: 6px 8px;
            border-radius: 6px;
            color: #6c757d;
            font-size: 20px;
            cursor: pointer;
            transition: var(--transition);
            line-height: 1;
        }
        #sidebarToggle:hover { background: var(--primary-soft); color: var(--primary); }

        .topbar-breadcrumb {
            flex: 1;
        }
        .topbar-breadcrumb .breadcrumb {
            margin: 0;
            font-size: 13px;
        }
        .topbar-breadcrumb .breadcrumb-item a {
            color: var(--accent);
            text-decoration: none;
        }
        .topbar-breadcrumb .breadcrumb-item.active { color: var(--muted); }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: #495057;
        }
        .topbar-user .user-avatar {
            width: 34px;
            height: 34px;
            background: var(--navy);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
        }
        .topbar-user .user-name { font-weight: 500; }
        .topbar-user .user-role {
            font-size: 11px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        /* Page content */
        .admin-content {
            flex: 1;
            padding: 24px;
        }

        /* =============================================
           SIDEBAR COLLAPSED
        ============================================= */
        body.sidebar-collapsed .admin-sidebar {
            transform: translateX(calc(-1 * var(--sidebar-width)));
        }
        body.sidebar-collapsed .admin-main {
            margin-left: 0;
        }

        /* Overlay mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1039;
        }
        body.sidebar-open-mobile .sidebar-overlay { display: block; }

        /* =============================================
           RESPONSIVE
        ============================================= */
        @media (max-width: 991px) {
            .admin-sidebar {
                transform: translateX(calc(-1 * var(--sidebar-width)));
            }
            .admin-main {
                margin-left: 0;
            }
            body.sidebar-open-mobile .admin-sidebar {
                transform: translateX(0);
            }
            body.sidebar-collapsed .admin-sidebar { transform: translateX(calc(-1 * var(--sidebar-width))); }
            body.sidebar-collapsed .admin-main { margin-left: 0; }
        }

        /* =============================================
           PAGE HEADER SECTION
        ============================================= */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--navy);
            margin: 0;
        }
        .page-header p {
            margin: 2px 0 0;
            font-size: 13.5px;
            color: var(--muted);
        }

        /* =============================================
           CARDS ADMIN
        ============================================= */
        .admin-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }
        .admin-card .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border);
            padding: 16px 20px;
            font-family: var(--font-heading);
            font-weight: 600;
            font-size: 15px;
            color: var(--navy);
        }
        .admin-card .card-body { padding: 20px; }

        /* Stat cards */
        .stat-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            height: 100%;
        }
        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: var(--primary-soft);
            color: var(--primary);
            flex-shrink: 0;
        }
        .stat-card-info { flex: 1; min-width: 0; }
        .stat-card-value {
            font-family: var(--font-heading);
            font-size: 26px;
            font-weight: 700;
            color: var(--navy);
            line-height: 1;
        }
        .stat-card-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .06em;
            margin-top: 6px;
        }

        /* Quick-link cards */
        .quick-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 12px;
            text-align: center;
            text-decoration: none;
            color: var(--ink);
            display: block;
            height: 100%;
            transition: var(--transition);
        }
        .quick-card:hover,
        .quick-card:focus-visible {
            border-color: var(--primary);
            box-shadow: 0 6px 18px rgba(15,39,66,.08);
            color: var(--primary);
        }
        .quick-card:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .quick-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin: 0 auto 10px;
            background: var(--primary-soft);
            color: var(--primary);
        }
        .quick-card:hover .quick-card-icon { background: var(--primary); color: #fff; }
        .quick-card-label { font-size: 13.5px; font-weight: 600; }

        /* Tuiles de visites (visitor_stats_widget.php) */
        .visit-tile { border: 1px solid var(--border); border-radius: 12px; height: 100%; }
        .visit-tile h6 { color: var(--muted); font-family: inherit; font-size: 12px; font-weight: 600; letter-spacing: .06em; }
        .visit-tile h2 { font-weight: 700; }
        .visit-tile small { color: var(--muted); }
        .visit-tile .visit-tile-icon {
            display: flex; align-items: center; justify-content: center;
            width: 46px; height: 46px; border-radius: 12px;
            background: var(--primary-soft); color: var(--primary); font-size: 21px;
        }
        .visit-tile.is-dark { background: var(--navy); border-color: var(--navy); }
        .visit-tile.is-dark h6, .visit-tile.is-dark small { color: #c3cfdc; }
        .visit-tile.is-dark h2 { color: #fff; }
        .visit-tile.is-dark .visit-tile-icon { background: rgba(242,184,75,.16); color: var(--gold); }

        @media (max-width: 575px) {
            .admin-content { padding: 16px; }
            .stat-card { flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px; }
            .stat-card-icon { width: 38px; height: 38px; font-size: 17px; border-radius: 10px; }
            .stat-card-value { font-size: 22px; }
            .stat-card-label { font-size: 11px; }
            .visit-tile .card-body { padding: 14px; }
            .visit-tile h2 { font-size: 22px; }
            .visit-tile .visit-tile-icon { display: none; }
            .admin-card .card-body { padding: 14px; }
            .quick-card { padding: 12px 8px; }
            .quick-card-icon { width: 40px; height: 40px; font-size: 18px; margin-bottom: 8px; }
            .quick-card-label { font-size: 12.5px; }
        }

        /* =============================================
           BUTTONS
        ============================================= */
        .btn-admin-primary {
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 8px 18px;
            font-size: 14px;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn-admin-primary:hover,
        .btn-admin-primary:focus-visible { background: var(--accent-dark); color: #fff; }
        .btn-admin-primary:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }

        /* =============================================
           TABLES
        ============================================= */
        .admin-table {
            font-size: 13.5px;
        }
        .admin-table thead th {
            background: #f5f7fb;
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid var(--border);
            font-weight: 600;
            padding: 10px 14px;
        }
        .admin-table tbody td {
            padding: 10px 14px;
            vertical-align: middle;
            border-color: #f0f2f5;
        }
        .admin-table tbody tr:hover { background: #f8fafd; }

        /* =============================================
           FORM ELEMENTS
        ============================================= */
        .form-label { font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 5px; }
        .form-control, .form-select {
            font-size: 13.5px;
            border-radius: 7px;
            border-color: #dee2e6;
            padding: 8px 12px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(22,78,135,.15);
        }

        /* =============================================
           ALERTS
        ============================================= */
        .alert { border-radius: 8px; font-size: 14px; }

        /* =============================================
           UTILITY
        ============================================= */
        .badge-role-admin  { background: var(--primary-soft); color: var(--primary); font-size: 11px; padding: 3px 8px; border-radius: 4px; }
        .badge-role-user   { background: #e6f4ec; color: #1e7a4c; font-size: 11px; padding: 3px 8px; border-radius: 4px; }
        .badge-role-slider { background: #fdf1da; color: #8a5a00; font-size: 11px; padding: 3px 8px; border-radius: 4px; }

        .section-divider {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--muted);
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
            margin: 24px 0 16px;
        }
    </style>
</head>
<body class="admin-body">

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============================================================
     SIDEBAR
============================================================ -->
<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand -->
    <a href="<?= URL_ADMIN_DASHBOARD ?>" class="sidebar-brand" aria-label="Tableau de bord de l'administration">
        <img src="<?= IMG_DIR ?>logoMingenre03.png" alt="Ministère du Genre, Famille et Enfant – Secrétariat National Permanent 1325">
    </a>
    <div class="sidebar-tag">Administration</div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <ul>
            <!-- TABLEAU DE BORD -->
            <li class="nav-section-title">Tableau de bord</li>
            <li>
                <a href="<?= URL_ADMIN_DASHBOARD ?>" class="<?= sidebarActive('dashboard', $activePage) ?>">
                    <i class="bi bi-speedometer2"></i> Vue d'ensemble
                </a>
            </li>

            <!-- CONTENU -->
            <li class="nav-section-title">Contenu</li>
            <li>
                <a href="<?= URL_ADDACTUALITES ?>" class="<?= sidebarActive('actualites', $activePage) ?>">
                    <i class="bi bi-newspaper"></i> Actualités
                </a>
            </li>
            <li>
                <a href="<?= URL_ADDDOCUMENTATIONS ?>" class="<?= sidebarActive('documentation', $activePage) ?>">
                    <i class="bi bi-file-earmark-text"></i> Documentation
                </a>
            </li>
            <li>
                <a href="<?= URL_ALLDOCUMENTATIONS ?>" class="<?= sidebarActive('all-documentations', $activePage) ?>">
                    <i class="bi bi-collection"></i> Toutes les docs
                </a>
            </li>

            <!-- MÉDIAS -->
            <li class="nav-section-title">Médias</li>
            <li>
                <a href="<?= URL_MANAGE_SLIDER ?>" class="<?= sidebarActive('slider', $activePage) ?>">
                    <i class="bi bi-images"></i> Slider
                </a>
            </li>
            <li>
                <a href="<?= URL_MANAGE_GALERIE ?>" class="<?= sidebarActive('gallery', $activePage) ?>">
                    <i class="bi bi-grid-3x3-gap"></i> Galerie
                </a>
            </li>
            <li>
                <a href="<?= URL_MANAGE_PARTENAIRES ?>" class="<?= sidebarActive('partenaires', $activePage) ?>">
                    <i class="bi bi-buildings"></i> Partenaires
                </a>
            </li>

            <!-- CONFIGURATION -->
            <li class="nav-section-title">Configuration</li>
            <li>
                <a href="<?= URL_MANAGE_AXES ?>" class="<?= sidebarActive('axes', $activePage) ?>">
                    <i class="bi bi-diagram-3"></i> Axes
                </a>
            </li>
            <li>
                <a href="<?= URL_MANAGE_FUNFACTS ?>" class="<?= sidebarActive('funfacts', $activePage) ?>">
                    <i class="bi bi-bar-chart-line"></i> Chiffres clés
                </a>
            </li>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <li>
                <a href="<?= URL_MANAGE_USERS ?>" class="<?= sidebarActive('users', $activePage) ?>">
                    <i class="bi bi-people"></i> Utilisateurs
                </a>
            </li>
            <li>
                <a href="<?= URL_MANAGE_SETTINGS ?>" class="<?= sidebarActive('settings', $activePage) ?>">
                    <i class="bi bi-gear"></i> Paramètres
                </a>
            </li>
            <li>
                <a href="<?= URL_MAINTENANCE_FICHIERS ?>" class="<?= sidebarActive('maintenance-fichiers', $activePage) ?>">
                    <i class="bi bi-file-earmark-x"></i> Fichiers inutilisés
                </a>
            </li>
            <?php endif; ?>

            <!-- SITE PUBLIC -->
            <li class="nav-section-title">Site public</li>
            <li>
                <a href="<?= URL_ACCUEIL ?>" target="_blank">
                    <i class="bi bi-globe2"></i> Voir le site
                </a>
            </li>
        </ul>
    </nav>

    <!-- Footer sidebar -->
    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>pagesweb/change_password.php" class="<?= sidebarActive('password', $activePage) ?>">
            <i class="bi bi-key"></i> Changer mot de passe
        </a>
        <a href="<?= URL_LOGOUT ?>" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i> Déconnexion
        </a>
    </div>

</aside>

<!-- ============================================================
     MAIN AREA
============================================================ -->
<div class="admin-main" id="adminMain">

    <!-- Topbar -->
    <header class="admin-topbar">
        <button type="button" id="sidebarToggle" title="Menu" aria-label="Afficher ou masquer le menu" aria-controls="adminSidebar">
            <i class="bi bi-list"></i>
        </button>

        <!-- Breadcrumb -->
        <nav class="topbar-breadcrumb" aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= URL_ADMIN_DASHBOARD ?>"><i class="bi bi-house-door"></i> Admin</a>
                </li>
                <?php foreach ($breadcrumb as $idx => $crumb): ?>
                    <?php if ($idx < count($breadcrumb) - 1): ?>
                        <li class="breadcrumb-item">
                            <a href="<?= htmlspecialchars($crumb['url'] ?? '#', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($crumb['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                        </li>
                    <?php else: ?>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($crumb['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>

        <!-- User info -->
        <div class="topbar-user">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['user'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="d-none d-sm-block">
                <div class="user-name"><?= htmlspecialchars($_SESSION['user'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <div class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            </div>
        </div>
    </header>

    <!-- Page content starts here -->
    <main class="admin-content">

<script>
(function() {
    // Sidebar toggle logic
    const toggle   = document.getElementById('sidebarToggle');
    const overlay  = document.getElementById('sidebarOverlay');
    const body     = document.body;
    const isMobile = () => window.innerWidth < 992;

    toggle.addEventListener('click', function() {
        if (isMobile()) {
            body.classList.toggle('sidebar-open-mobile');
        } else {
            body.classList.toggle('sidebar-collapsed');
        }
    });

    overlay.addEventListener('click', function() {
        body.classList.remove('sidebar-open-mobile');
    });

    // Restore desktop state from localStorage
    if (!isMobile() && localStorage.getItem('sidebarCollapsed') === 'true') {
        body.classList.add('sidebar-collapsed');
    }

    toggle.addEventListener('click', function() {
        if (!isMobile()) {
            localStorage.setItem('sidebarCollapsed', body.classList.contains('sidebar-collapsed') ? 'true' : 'false');
        }
    });

    // Close sidebar on resize to desktop
    window.addEventListener('resize', function() {
        if (!isMobile()) {
            body.classList.remove('sidebar-open-mobile');
        }
    });
})();
</script>
