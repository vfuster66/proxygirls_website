<?php
/**
 * ProxyGirl's · traitement du formulaire de contact (o2switch, PHP 8).
 *
 * Protections :
 *  - POST uniquement, origine vérifiée (anti-CSRF) ;
 *  - champ piège (honeypot) et délai minimal de remplissage (anti-robots) ;
 *  - limite de 5 envois par heure et par adresse IP (stockée hachée, hors du dossier public) ;
 *  - validation stricte de chaque champ, sujets sur liste blanche ;
 *  - aucune injection d'en-têtes mail possible (retours à la ligne refusés) ;
 *  - aucune donnée renvoyée telle quelle dans la réponse.
 */

declare(strict_types=1);

const RECIPIENT = 'contact@proxygirls.fr';
const SENDER = 'site@proxygirls.fr'; // adresse du domaine, pour que SPF/DKIM d'o2switch passent
const ALLOWED_ORIGINS = ['https://www.proxygirls.fr', 'https://proxygirls.fr'];
const SUBJECTS = [
    'question' => 'Une question',
    'atelier' => 'Participer à un atelier',
    'organiser' => 'Organiser un atelier',
    'partenariat' => 'Devenir partenaire',
    'presse' => 'Presse',
];
const MIN_SECONDS = 3;
const MAX_PER_HOUR = 5;

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function finish(int $status, string $code, bool $json): never
{
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $code === 'ok', 'code' => $code]);
    } else {
        header('Location: /contact/' . ($code === 'ok' ? 'merci/' : '?erreur=' . rawurlencode($code)), true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

// Origine : le formulaire doit venir du site lui-même.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === '' && isset($_SERVER['HTTP_REFERER'])) {
    $p = parse_url($_SERVER['HTTP_REFERER']);
    $origin = isset($p['scheme'], $p['host']) ? $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') : '';
}
if (!in_array($origin, ALLOWED_ORIGINS, true)) {
    finish(403, 'origine', $wantsJson);
}

// Robots : champ piège rempli ou envoi trop rapide → on fait semblant d'accepter.
if (trim((string)($_POST['site_web'] ?? '')) !== '') {
    finish(200, 'ok', $wantsJson);
}
$started = filter_var($_POST['t'] ?? null, FILTER_VALIDATE_INT);
if ($started !== false && $started !== null && (time() - intdiv($started, 1000)) < MIN_SECONDS) {
    finish(200, 'ok', $wantsJson);
}

// Champs
// Chaque champ doit être une simple chaîne (pas de tableau nom[]=…).
foreach ($_POST as $value) {
    if (!is_string($value)) finish(422, 'format', $wantsJson);
}
$clean = static fn(string $k, int $max): string => mb_substr(trim($_POST[$k] ?? ''), 0, $max);
$name = $clean('nom', 100);
$email = $clean('email', 254);
$subjectKey = $clean('sujet', 20);
$message = $clean('message', 5000);
$consent = ($_POST['consentement'] ?? '') === 'oui';

$hasNewline = static fn(string $s): bool => preg_match('/[\r\n\0]/', $s) === 1;
if ($name === '' || $hasNewline($name)) finish(422, 'nom', $wantsJson);
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $hasNewline($email)) finish(422, 'email', $wantsJson);
if (!array_key_exists($subjectKey, SUBJECTS)) finish(422, 'sujet', $wantsJson);
if (mb_strlen($message) < 10) finish(422, 'message', $wantsJson);
if (!$consent) finish(422, 'consentement', $wantsJson);

// Limite d'envois par IP, stockée hors du dossier public.
$dir = dirname(__DIR__) . '/.proxygirls-contact';
if (!is_dir($dir)) @mkdir($dir, 0700, true);
$saltFile = $dir . '/.sel';
if (!is_file($saltFile)) @file_put_contents($saltFile, bin2hex(random_bytes(32)), LOCK_EX);
@chmod($saltFile, 0600);
$ipHash = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', (string)@file_get_contents($saltFile));
$file = $dir . '/' . $ipHash;
$now = time();
$hits = [];
if (is_file($file)) {
    $hits = array_filter(array_map('intval', explode(',', (string)file_get_contents($file))), fn($t) => $t > $now - 3600);
}
if (count($hits) >= MAX_PER_HOUR) finish(429, 'limite', $wantsJson);
$hits[] = $now;
@file_put_contents($file, implode(',', $hits), LOCK_EX);
@chmod($file, 0600);

// Envoi
$subject = "[Site ProxyGirl's] " . SUBJECTS[$subjectKey] . ' · ' . $name;
$body = "Nouveau message depuis le formulaire du site\n\n"
    . 'Nom : ' . $name . "\n"
    . 'Email : ' . $email . "\n"
    . 'Sujet : ' . SUBJECTS[$subjectKey] . "\n"
    . 'Date : ' . date('d/m/Y H:i') . "\n\n"
    . $message . "\n";
$headers = [
    'From' => "ProxyGirl's <" . SENDER . '>',
    'Reply-To' => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
    'X-Mailer' => 'ProxyGirls-Site',
];

$sent = mail(RECIPIENT, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers, '-f' . SENDER);
finish($sent ? 200 : 500, $sent ? 'ok' : 'envoi', $wantsJson);
