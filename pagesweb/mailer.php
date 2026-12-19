<?php
/**
 * Envoi d'e-mails du site (formulaire de contact, test depuis l'administration).
 *
 * 1. SMTP authentifié (PHPMailer) si des identifiants réels sont définis dans
 *    config/secrets.php (SECRET_SMTP_HOST, _USER, _PASS, _PORT, _SECURE) ;
 * 2. sinon, ou si le SMTP échoue : fonction mail() du serveur, via PHPMailer
 *    pour encoder correctement les accents (UTF-8) et l'expéditeur.
 *
 * Les échecs sont journalisés hors du site public quand c'est possible
 * (dossier sn1325_logs à côté du site), sans le contenu des messages.
 */

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

if (!defined('SN_CONTACT_RECIPIENT')) {
    define('SN_CONTACT_RECIPIENT', 'projet1325@gmail.com'); // boîte qui reçoit les messages du formulaire
}
if (!defined('SN_MAIL_FROM')) {
    define('SN_MAIL_FROM', 'no-reply@info1325.cd');
}
if (!defined('SN_MAIL_FROM_NAME')) {
    define('SN_MAIL_FROM_NAME', 'Site SN1325');
}

/** Paramètres SMTP s'ils sont réellement renseignés, sinon null. */
function sn_mail_smtp_config(): ?array
{
    $secrets = __DIR__ . '/../config/secrets.php';
    if (!is_file($secrets)) {
        return null;
    }
    require_once $secrets;
    if (!defined('SECRET_SMTP_HOST') || !defined('SECRET_SMTP_USER') || !defined('SECRET_SMTP_PASS')) {
        return null;
    }
    $host = trim((string)SECRET_SMTP_HOST);
    $user = trim((string)SECRET_SMTP_USER);
    $pass = (string)SECRET_SMTP_PASS;
    // Valeurs vides ou laissées telles que dans secrets.example.php
    if ($host === '' || $pass === '' || !filter_var($user, FILTER_VALIDATE_EMAIL)
        || stripos($host . $user . $pass, 'votre') !== false) {
        return null;
    }
    $secure = defined('SECRET_SMTP_SECURE') ? strtolower(trim((string)SECRET_SMTP_SECURE)) : 'ssl';
    return [
        'host'   => $host,
        'user'   => $user,
        'pass'   => $pass,
        'port'   => defined('SECRET_SMTP_PORT') ? (int)SECRET_SMTP_PORT : 465,
        'secure' => $secure === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS,
    ];
}

function sn_mail_log(string $line): void
{
    $dirs = [dirname(__DIR__, 2) . '/sn1325_logs', __DIR__ . '/../mail/logs'];
    foreach ($dirs as $dir) {
        if ((is_dir($dir) || @mkdir($dir, 0750, true)) && is_writable($dir)) {
            @file_put_contents($dir . '/mail.log', date('c') . ' ' . $line . "\n", FILE_APPEND | LOCK_EX);
            return;
        }
    }
    error_log('SN1325 mail: ' . $line);
}

function sn_mail_build(string $to, string $subject, string $body, string $replyTo, string $replyName): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->Encoding = PHPMailer::ENCODING_QUOTED_PRINTABLE;
    $mail->addAddress($to);
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $mail->addReplyTo($replyTo, $replyName);
    }
    $mail->Subject = $subject;
    // Fins de ligne CRLF : sinon l'encodage quoted-printable code les sauts de ligne en =0A
    $mail->Body = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $body));
    $mail->isHTML(false);
    return $mail;
}

/**
 * Envoie un e-mail texte.
 *
 * @return array{sent: bool, method: string, error: string}
 */
function sn_mail_send(string $to, string $subject, string $body, string $replyTo = '', string $replyName = ''): array
{
    $errors = [];

    $smtp = sn_mail_smtp_config();
    if ($smtp !== null) {
        try {
            $mail = sn_mail_build($to, $subject, $body, $replyTo, $replyName);
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['user'];
            $mail->Password = $smtp['pass'];
            $mail->SMTPSecure = $smtp['secure'];
            $mail->Port = $smtp['port'];
            $mail->Timeout = 15;
            $mail->setFrom($smtp['user'], SN_MAIL_FROM_NAME);
            $mail->send();
            return ['sent' => true, 'method' => 'smtp', 'error' => ''];
        } catch (Throwable $e) {
            $errors[] = 'SMTP : ' . (isset($mail) && $mail->ErrorInfo ? $mail->ErrorInfo : $e->getMessage());
        }
    }

    try {
        $mail = sn_mail_build($to, $subject, $body, $replyTo, $replyName);
        $mail->isMail();
        $mail->setFrom(SN_MAIL_FROM, SN_MAIL_FROM_NAME);
        $mail->Sender = SN_MAIL_FROM; // adresse d'enveloppe (retours, SPF)
        $mail->send();
        if ($errors) {
            sn_mail_log('envoi de secours via mail() après échec ; ' . implode(' | ', $errors) . ' ; objet : ' . $subject);
        }
        return ['sent' => true, 'method' => 'mail', 'error' => implode(' | ', $errors)];
    } catch (Throwable $e) {
        $errors[] = 'mail() : ' . (isset($mail) && $mail->ErrorInfo ? $mail->ErrorInfo : $e->getMessage());
    }

    sn_mail_log('ÉCHEC ; ' . implode(' | ', $errors) . ' ; objet : ' . $subject);
    return ['sent' => false, 'method' => $smtp !== null ? 'smtp' : 'mail', 'error' => implode(' | ', $errors)];
}
