<?php
// Formulaire de contact : envoi par e-mail (pagesweb/mailer.php), puis proposition WhatsApp
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../pagesweb/csrf_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate(false)) {
	http_response_code(403);
	exit('Requête invalide. Veuillez recharger la page de contact et réessayer.');
}

function clean_contact_text(string $value, int $maxLength): string {
	$value = preg_replace('/[\r\n]+/', ' ', trim($value));
	return mb_substr($value, 0, $maxLength);
}

$name = clean_contact_text((string)($_POST['name'] ?? ''), 120);
$email = trim((string)($_POST['email'] ?? ''));
$phone = clean_contact_text((string)($_POST['phone'] ?? ''), 40);
$subject = clean_contact_text((string)($_POST['subject'] ?? 'Message via site'), 180);
$message = trim((string)($_POST['message'] ?? ''));
$message = mb_substr($message, 0, 5000);

if (
	mb_strlen($name) < 2 ||
	!filter_var($email, FILTER_VALIDATE_EMAIL) ||
	mb_strlen($phone) < 7 ||
	mb_strlen($subject) < 3 ||
	mb_strlen($message) < 10
) {
	http_response_code(400);
	exit('Veuillez remplir correctement tous les champs obligatoires.');
}

require_once __DIR__ . '/../pagesweb/mailer.php';
require_once __DIR__ . '/../pagesweb/connectDb.php'; // $pdo pour le limiteur
require_once __DIR__ . '/../pagesweb/rate_limiter.php';

// Limite anti-abus : 5 messages par heure et par adresse IP
$clientIp = get_client_ip();
$rate = rate_limit_check('contact', $clientIp, 5, 3600);
if (!$rate['allowed']) {
	http_response_code(429);
	exit('Trop de messages envoyés depuis votre connexion. Veuillez réessayer dans une heure.');
}
rate_limit_record('contact', $clientIp, 5, 3600);

$full_subject = 'Nouveau message du site : ' . ($subject ?: 'Contact');
$email_message = "Nom : " . $name . "\nE-mail : " . $email . "\nTéléphone : " . $phone . "\nObjet : " . $subject
	. "\n\nMessage :\n" . $message . "\n\n--\nEnvoyé depuis le formulaire de contact de info1325.cd\n";

$result = sn_mail_send(SN_CONTACT_RECIPIENT, $full_subject, $email_message, $email, $name);
$sent = $result['sent'];

// Prepare WhatsApp prefilled message and redirect user to a redirect page that opens WhatsApp
$wa_text = rawurlencode("Message de: $name\nEmail: $email\nPhone: $phone\nSujet: $subject\n\n$message");
$wa_url = "https://wa.me/243821550225?text=" . $wa_text;

header('Location: /mail/wa_redirect.php?wa=' . urlencode($wa_url) . '&sent=' . ($sent ? '1' : '0'));
exit;
