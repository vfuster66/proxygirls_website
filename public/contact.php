<?php
/**
 * Formulaire de contact ProxyGirl's : reçoit le message et l'envoie par email.
 *
 * Sécurité :
 *  - POST uniquement, corps limité à 16 Ko ;
 *  - origine vérifiée (en-tête Origin ou Referer, nom d'hôte exact) contre les envois depuis d'autres sites ;
 *  - piège à robots (champ caché) et délai minimal de remplissage ;
 *  - limite de 3 envois par adresse IP toutes les 10 minutes (fichier hors du site) ;
 *  - champs validés et bornés, retours à la ligne retirés de tout ce qui va dans un en-tête
 *    (pas d'injection d'en-têtes mail), email en texte brut uniquement ;
 *  - aucune donnée conservée, aucun détail technique renvoyé au navigateur.
 */

declare(strict_types=1);

const RECIPIENT = 'contact@proxygirls.fr';
const SENDER = 'contact@proxygirls.fr';
const ALLOWED_HOSTS = ['www.proxygirls.fr', 'proxygirls.fr', 'localhost', '127.0.0.1'];
const SUBJECTS = ['Adhésion', 'Ateliers', 'Partenariat', 'Presse', 'Autre'];
const RATE_MAX = 3;
const RATE_WINDOW = 600;
const MIN_FILL_SECONDS = 3;

header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

/** Réponse JSON pour le script de la page, redirection pour un navigateur sans JavaScript. */
function respond(int $code, array $payload): never
{
    global $wantsJson;
    if ($wantsJson) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . (($payload['success'] ?? false) ? '/merci/' : '/#contact'), true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'error' => 'Méthode non autorisée.']);
}

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    respond(413, ['success' => false, 'error' => 'Message trop volumineux.']);
}

// Origine : le nom d'hôte doit correspondre exactement (pas de « proxygirls.fr.exemple.com »).
$source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
$sourceHost = strtolower((string) parse_url($source, PHP_URL_HOST));
if ($sourceHost === '' || !in_array($sourceHost, ALLOWED_HOSTS, true)) {
    respond(403, ['success' => false, 'error' => 'Origine non autorisée.']);
}

$field = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$oneLine = static fn (string $v): string => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '');

// Robots : champ piège rempli ou formulaire envoyé trop vite. On répond « succès » sans rien envoyer.
$sentAt = (int) $field('t');
if ($field('website') !== '' || ($sentAt > 0 && time() - $sentAt < MIN_FILL_SECONDS)) {
    respond(200, ['success' => true]);
}

$firstname = $oneLine($field('firstname'));
$name = $oneLine($field('name'));
$email = $oneLine($field('email'));
$subject = in_array($field('subject'), SUBJECTS, true) ? $field('subject') : 'Autre';
$message = str_replace("\r\n", "\n", $field('message'));
$message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message) ?? '';
$message = preg_replace("/\n{3,}/", "\n\n", $message) ?? '';

$errors = [];
if ($firstname === '' || mb_strlen($firstname) > 80) {
    $errors['firstname'] = 'Indiquez votre prénom.';
}
if ($name === '' || mb_strlen($name) > 80) {
    $errors['name'] = 'Indiquez votre nom.';
}
if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors['email'] = "Cette adresse email n'est pas valide.";
}
$len = mb_strlen($message);
if ($len < 10 || $len > 5000) {
    $errors['message'] = 'Votre message doit faire entre 10 et 5000 caractères.';
}
if (!mb_check_encoding($firstname . $name . $email . $message, 'UTF-8')) {
    $errors['message'] = 'Caractères non valides.';
}
if ($errors) {
    respond(422, ['success' => false, 'errors' => $errors, 'error' => 'Vérifiez les champs signalés.']);
}

// Limite d'envois par IP, stockée hors de la racine web (IP hachée, effacée après 10 minutes).
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';
$rateFile = sys_get_temp_dir() . '/pg_contact_' . hash('sha256', $ip . __FILE__);
$now = time();
$hits = [];
$fh = @fopen($rateFile, 'c+');
if ($fh !== false && flock($fh, LOCK_EX)) {
    $raw = stream_get_contents($fh) ?: '';
    $hits = array_values(array_filter(array_map('intval', explode(',', $raw)), static fn (int $t) => $t > $now - RATE_WINDOW));
    if (count($hits) >= RATE_MAX) {
        flock($fh, LOCK_UN);
        fclose($fh);
        respond(429, ['success' => false, 'error' => 'Trop de messages envoyés. Réessayez dans quelques minutes.']);
    }
}

$body = "Nouveau message depuis le formulaire de contact de proxygirls.fr\n\n"
    . "Prénom : {$firstname}\n"
    . "Nom : {$name}\n"
    . "Email : {$email}\n"
    . "Sujet : {$subject}\n"
    . "Date : " . date('d/m/Y H:i') . "\n\n"
    . "Message :\n\n{$message}\n";

$mailSubject = mb_encode_mimeheader("[ProxyGirl's] {$subject} · {$firstname} {$name}", 'UTF-8', 'B', "\r\n");
$headers = [
    'From' => "ProxyGirl's <" . SENDER . '>',
    'Reply-To' => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
];

$sent = mail(RECIPIENT, $mailSubject, $body, $headers, '-f' . SENDER);

if ($fh !== false) {
    if ($sent) {
        $hits[] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, implode(',', $hits));
    }
    flock($fh, LOCK_UN);
    fclose($fh);
}

if (!$sent) {
    error_log('[contact] échec de mail()');
    respond(500, ['success' => false, 'error' => "Le message n'a pas pu partir. Écrivez-nous à " . RECIPIENT . '.']);
}

respond(200, ['success' => true]);
