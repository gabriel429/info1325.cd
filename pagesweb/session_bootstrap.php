<?php
/**
 * Démarrage unique et sécurisé de la session PHP.
 *
 * Toutes les pages passent par ce fichier au lieu d'appeler session_start()
 * directement, pour que le cookie PHPSESSID soit toujours :
 *   - HttpOnly : illisible par JavaScript (limite le vol de session par XSS) ;
 *   - Secure   : envoyé seulement en HTTPS (en local http, il reste non sécurisé) ;
 *   - SameSite=Lax : non envoyé par les formulaires d'autres sites (CSRF).
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
