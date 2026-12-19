<?php
// Start session and output buffering to avoid "headers already sent" issues
require_once __DIR__ . '/session_bootstrap.php';
ob_start();
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once $dateDbConnect; // provides $pdo
require_once __DIR__ . '/rate_limiter.php'; // Rate limiting protection

// Ensure users table exists and create a default admin if none exists
function ensureUsersTable(
    PDO $pdo,
    bool $isLocalEnv = false
) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL DEFAULT 'admin',
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add 'active' column if it doesn't exist (for existing tables)
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER role");
    } catch (PDOException $e) {
        // Column already exists, ignore
    }

    // If no users, create default admin
    $stmt = $pdo->query("SELECT COUNT(*) as c FROM users");
    $count = (int)$stmt->fetchColumn();
    if ($count === 0 && $isLocalEnv) {
        $defaultEmail = 'admin@sn1325.cd';
        $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users (email, password, role, active) VALUES (:e,:p,:r,:a)');
        $ins->execute([':e'=>$defaultEmail,':p'=>$defaultPassword,':r'=>'admin',':a'=>1]);
        // Note: first-time password is "admin123" — change it after first login.
    } elseif ($count === 0) {
        error_log('Aucun utilisateur administrateur configuré. Créez le premier compte manuellement en production.');
    }
}

ensureUsersTable($pdo, $isLocal ?? false);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Get client IP for rate limiting
    $client_ip = get_client_ip();

    // Check rate limit (5 attempts per 15 minutes)
    $rate_check = rate_limit_check('login', $client_ip, 5, 900);

    if (!$rate_check['allowed']) {
        $time_remaining = format_time_remaining($rate_check['reset_time'] - time());
        $error = "Trop de tentatives de connexion échouées. Veuillez réessayer dans $time_remaining.";
    } elseif ($email === '' || $password === '') {
        $error = 'Veuillez renseigner tous les champs.';
        rate_limit_record('login', $client_ip);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email'=>$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password'])) {
          // Check if account is active
          if (!($user['active'] ?? 1)) {
            $error = 'Votre compte a été désactivé. Veuillez contacter un administrateur.';
            rate_limit_record('login', $client_ip);
          } else {
            // Successful login - reset rate limit
            rate_limit_reset('login', $client_ip);

            // Set session variables
            session_regenerate_id(true);
            $_SESSION['user'] = $user['email'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['active'] = $user['active'];

            // Redirect admins directly to the admin dashboard
            if (isset($user['role']) && $user['role'] === 'admin') {
              header('Location: ' . URL_ADMIN_DASHBOARD);
            } else {
              header('Location: ' . URL_ADDSPACEADMIN);
            }
            exit;
          }
        } else {
            $error = 'Email ou mot de passe incorrect.';
            rate_limit_record('login', $client_ip);
        }
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion – Administration SN1325</title>
    <link rel="icon" type="image/png" href="<?= IMG_DIR ?>favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Couleurs du site public (css/theme.css) */
        :root {
            --navy: #0f2742; --navy-soft: #183a5e; --primary: #164e87; --primary-hover: #0f3a66;
            --primary-soft: #e7eef7; --gold: #f2b84b; --ink: #1d2430; --muted: #5a6575;
            --border: #d5dde8; --danger: #b42318;
            --font-heading: 'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
            --font-body: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f5f7fb;
            color: var(--ink);
            font-family: var(--font-body);
            font-size: 15px;
            line-height: 1.6;
        }
        .login-shell {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            max-width: 900px;
            background: #fff;
            border: 1px solid #e3e8ef;
            border-radius: 16px;
            box-shadow: 0 14px 34px rgba(15, 39, 66, .12);
            overflow: hidden;
        }
        .login-brand {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 32px;
            padding: 40px;
            background: linear-gradient(160deg, var(--navy) 0%, var(--navy-soft) 100%);
            color: #fff;
        }
        .login-brand img { display: block; width: 210px; max-width: 100%; height: auto; }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font: 600 12px/1.2 var(--font-heading);
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--gold);
        }
        .eyebrow::before { content: ""; width: 24px; height: 3px; border-radius: 3px; background: var(--gold); }
        .login-brand h1 {
            margin: 12px 0 10px;
            font: 700 26px/1.25 var(--font-heading);
        }
        .login-brand p { margin: 0; color: rgba(255, 255, 255, .8); }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }
        .back-link:hover { color: var(--gold); }
        .login-form { padding: 44px 40px; }
        .login-form h2 { margin: 0 0 6px; font: 700 22px/1.3 var(--font-heading); color: var(--navy); }
        .login-form .intro { margin: 0 0 24px; color: var(--muted); }
        .field { margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        .field input {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font: inherit;
            color: var(--ink);
            background: #fff;
            transition: border-color .2s, box-shadow .2s;
        }
        .field input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(22, 78, 135, .18);
        }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 104px; }
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            padding: 6px 10px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--primary);
            font: 600 13px/1 var(--font-body);
            cursor: pointer;
        }
        .toggle-password:hover { background: var(--primary-soft); }
        .toggle-password:focus-visible, .back-link:focus-visible, .btn-login:focus-visible {
            outline: 2px solid var(--gold);
            outline-offset: 2px;
        }
        .btn-login {
            width: 100%;
            min-height: 48px;
            margin-top: 6px;
            border: 0;
            border-radius: 999px;
            background: var(--primary);
            color: #fff;
            font: 600 15px/1 var(--font-heading);
            cursor: pointer;
            transition: background-color .2s;
        }
        .btn-login:hover { background: var(--primary-hover); }
        .login-error {
            margin-bottom: 20px;
            padding: 12px 14px;
            border: 1px solid #f3c3be;
            border-left: 4px solid var(--danger);
            border-radius: 10px;
            background: #fdf1f0;
            color: var(--danger);
            font-size: 14px;
        }
        .login-note { margin: 22px 0 0; color: var(--muted); font-size: 13px; text-align: center; }
        @media (max-width: 767px) {
            body { padding: 0; align-items: stretch; background: #fff; }
            .login-shell { grid-template-columns: 1fr; border: 0; border-radius: 0; box-shadow: none; }
            .login-brand { padding: 22px 20px 24px; gap: 18px; }
            .login-brand img { width: 165px; }
            .login-brand h1 { font-size: 20px; margin-top: 8px; }
            .login-brand p { display: none; }
            .login-form { padding: 28px 20px 36px; }
        }
    </style>
</head>
<body>
<main class="login-shell">
    <section class="login-brand">
        <img src="<?= IMG_DIR ?>logoMingenre03.png" alt="Ministère du Genre, Famille et Enfant – Secrétariat National Permanent 1325">
        <div>
            <span class="eyebrow">Espace d’administration</span>
            <h1>Secrétariat National Permanent 1325</h1>
            <p>Gestion des actualités, de la documentation et des contenus du site info1325.cd.</p>
        </div>
        <a class="back-link" href="<?= URL_ACCUEIL ?>"><span aria-hidden="true">←</span> Retour au site public</a>
    </section>

    <section class="login-form">
        <h2>Connexion</h2>
        <p class="intro">Saisissez vos identifiants pour accéder à l’administration.</p>
        <?php if ($error): ?>
            <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" novalidate>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="username" required value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" aria-controls="password" aria-pressed="false">Afficher</button>
                </div>
            </div>
            <button type="submit" class="btn-login">Se connecter</button>
        </form>
        <p class="login-note">Mot de passe oublié ? Contactez un administrateur du Secrétariat.</p>
    </section>
</main>
<script>
(function () {
    var button = document.querySelector('.toggle-password');
    var input = document.getElementById('password');
    if (!button || !input) return;
    button.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Masquer' : 'Afficher';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        input.focus();
    });
})();
</script>
</body>
</html>
