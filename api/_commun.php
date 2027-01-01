<?php
// Outils partagés par les fonctions du site (hébergement OVH, PHP 8).
//
// Les clés ne sont JAMAIS dans ce dossier, qui est public sur GitHub. Elles sont lues dans
// le fichier « kokolawson-config.php », rangé à la racine de l'hébergement, à côté de « www »
// et donc hors d'atteinte d'un navigateur. Modèle : outils-ovh/kokolawson-config.exemple.php.

declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

const LISTE_LIVE = 3;
const LISTE_NEWSLETTER = 4;
const SITE = 'https://kokolawson.com';
const EXPEDITEUR = ['name' => 'Koko Lawson Adoté', 'email' => 'contact@kokolawson.com'];
const CANAL_INCONNU = 'direct ou inconnu';
const CANAL_ALIAS = ['lnkd.in' => 'linkedin', 'ig' => 'instagram', 'yt' => 'youtube', 'youtu.be' => 'youtube', 'wa' => 'whatsapp'];
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août',
    'septembre', 'octobre', 'novembre', 'décembre'];

function reglage(string $nom): string
{
    static $config = null;
    if ($config === null) {
        $fichier = getenv('KOKO_CONFIG') ?: dirname(__DIR__, 2) . '/kokolawson-config.php';
        $config = is_file($fichier) ? (array) require $fichier : [];
    }
    return trim((string) ($config[$nom] ?? ''));
}

// ---- Réponses ----

function repondJson(array $objet, int $statut): never
{
    http_response_code($statut);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($objet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function repondTexte(string $texte, int $statut): never
{
    http_response_code($statut);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $texte;
    exit;
}

// ---- Entrées ----

function methode(): string
{
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

// Seules les pages du site peuvent appeler les fonctions du quiz, des drivers et du canal.
// ORIGINE_TEST sert à essayer le site sur l'adresse provisoire d'OVH ; la vider ensuite.
function exigeOrigine(): void
{
    $origine = $_SERVER['HTTP_ORIGIN'] ?? '';
    $test = reglage('ORIGINE_TEST');
    if (preg_match('~^https://(www\.)?kokolawson\.com$~D', $origine) || ($test !== '' && $origine === $test)) {
        return;
    }
    repondJson(['erreur' => 'Origine refusée'], 403);
}

function lisJson(): array
{
    $corps = (string) file_get_contents('php://input', false, null, 0, 20001);
    $donnees = strlen($corps) > 20000 ? null : json_decode($corps, true);
    if (!is_array($donnees)) {
        repondJson(['erreur' => 'Contenu illisible'], 400);
    }
    return $donnees;
}

function chaine(mixed $valeur): string
{
    return is_scalar($valeur) ? (string) $valeur : '';
}

function rogne(string $texte): string
{
    return (string) preg_replace('/^\s+|\s+$/u', '', $texte);
}

function emailValide(string $email): bool
{
    return preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/uD', $email) === 1;
}

// Lettres, espaces, apostrophes et traits d'union seulement : ni adresse de site ni message
// glissé dans un mail signé Koko.
function prenomPropre(mixed $valeur): string
{
    return mb_substr(rogne((string) preg_replace('/[^\p{L}\p{M} \'’-]+/u', ' ', chaine($valeur))), 0, 40);
}

function echappe(string|int $texte): string
{
    return str_replace(['&', '<', '>', '"'], ['&amp;', '&lt;', '&gt;', '&quot;'], (string) $texte);
}

// « mardi 29 décembre 2026 à 22:48 », heure de Paris.
function maintenantEnToutesLettres(): string
{
    $d = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));
    return JOURS[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . MOIS[(int) $d->format('n') - 1]
        . $d->format(' Y') . ' à ' . $d->format('H:i');
}

// ---- Brevo ----

// Renvoie ['statut' => 0 si le réseau n'a pas répondu, 'ok' => bool, 'texte' => réponse].
function brevo(string $verbe, string $chemin, ?array $corps = null): array
{
    $base = reglage('BREVO_URL') ?: 'https://api.brevo.com/v3';
    $c = curl_init($base . $chemin);
    $options = [
        CURLOPT_CUSTOMREQUEST => $verbe,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['api-key: ' . reglage('BREVO_API_KEY'), 'content-type: application/json', 'accept: application/json'],
    ];
    if ($corps !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    curl_setopt_array($c, $options);
    $texte = curl_exec($c);
    $statut = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    if ($texte === false) {
        $texte = curl_error($c);
        $statut = 0;
    }
    return ['statut' => $statut, 'ok' => $statut >= 200 && $statut < 300, 'texte' => (string) $texte];
}

function signale(string $quoi, array $rep): void
{
    if (!$rep['ok']) {
        error_log("$quoi {$rep['statut']} {$rep['texte']}");
    }
}

function destinataire(string $email, string $prenom): array
{
    return $prenom !== '' ? ['email' => $email, 'name' => $prenom] : ['email' => $email];
}

// ---- Canal d'arrivée (champs Brevo CANAL_ARRIVEE et CANAL_CAMPAGNE) ----
// Seul le premier canal compte : on n'écrit que pour un contact qui vient d'être créé.

function canalPropre(mixed $texte, int $max): string
{
    $t = (string) preg_replace('~[^a-z0-9 ._/-]~', '', mb_strtolower(chaine($texte)));
    return substr(trim($t), 0, $max);
}

// Un échec ici ne doit jamais bloquer l'inscription ni l'envoi du mail.
function enregistreCanal(string $email, mixed $canal, mixed $campagne): void
{
    $c = canalPropre($canal, 40);
    $detail = canalPropre($campagne, 100);
    $attributs = ['CANAL_ARRIVEE' => CANAL_ALIAS[$c] ?? ($c !== '' ? $c : CANAL_INCONNU)];
    if ($detail !== '') {
        $attributs['CANAL_CAMPAGNE'] = $detail;
    }
    signale('Canal Brevo refusé', brevo('PUT', '/contacts/' . rawurlencode($email), ['attributes' => $attributs]));
}

// ---- Webhooks Tally ----

// Vérifie la configuration et la signature, puis renvoie les champs du formulaire.
function champsTally(): array
{
    if (methode() !== 'POST') {
        repondTexte('Méthode non autorisée', 405);
    }
    $secret = reglage('TALLY_SIGNING_SECRET');
    if (reglage('BREVO_API_KEY') === '' || $secret === '') {
        error_log('Configuration incomplète : BREVO_API_KEY ou TALLY_SIGNING_SECRET absent');
        repondTexte('Configuration incomplète', 500);
    }
    $corps = (string) file_get_contents('php://input');
    $attendue = base64_encode(hash_hmac('sha256', $corps, $secret, true));
    if (!hash_equals($attendue, $_SERVER['HTTP_TALLY_SIGNATURE'] ?? '')) {
        repondTexte('Signature invalide', 401);
    }
    $champs = json_decode($corps, true)['data']['fields'] ?? null;
    if (!is_array($champs)) {
        repondTexte('Contenu illisible', 400);
    }
    return $champs;
}

function champ(array $champs, callable $test): ?array
{
    foreach ($champs as $c) {
        if (is_array($c) && $test($c)) {
            return $c;
        }
    }
    return null;
}

function champParLibelle(array $champs, string $motif): ?array
{
    return champ($champs, fn ($c) => preg_match($motif, chaine($c['label'] ?? '')) === 1);
}

function valeurTexte(?array $champ): string
{
    return is_string($champ['value'] ?? null) ? rogne($champ['value']) : '';
}

// Tally renvoie les identifiants des options cochées, on les traduit en libellés.
function choixRetenus(?array $champ): array
{
    $valeur = $champ['value'] ?? null;
    if (is_bool($valeur)) {
        return $valeur ? ['Oui'] : [];
    }
    if (!is_array($valeur)) {
        return [];
    }
    $libelles = array_column($champ['options'] ?? [], 'text', 'id');
    return array_map(fn ($id) => $libelles[$id] ?? (string) $id, $valeur);
}

// Le champ « Mail » peut être un bloc Email ou un simple texte court selon le formulaire.
function emailTally(array $champs): string
{
    $candidats = [champ($champs, fn ($c) => ($c['type'] ?? '') === 'INPUT_EMAIL'), champParLibelle($champs, '/mail/i')];
    foreach ($candidats as $c) {
        $v = valeurTexte($c);
        if (emailValide($v)) {
            return $v;
        }
    }
    return '';
}

// ---- Mails du quiz et du mini-test ----

const POLICE_SERIF = "Georgia,'Times New Roman',serif";
const POLICE_SANS = 'Arial,Helvetica,sans-serif';
const POLICE_MONO = "'Courier New',monospace";

function etiquetteMail(string $texte, string $couleur = '#0F766E', int $marge = 8): string
{
    return '<p style="margin:0 0 ' . $marge . 'px;font-family:' . POLICE_MONO . ';font-size:12px;letter-spacing:.1em;color:' . $couleur . ';font-weight:bold">' . $texte . '</p>';
}

// Ajoute en tête du mail l'encadré de suivi destiné à Koko. Les valeurs de $infos sont du HTML.
function avecEncadre(string $html, string $titre, array $infos, string $qui): string
{
    $e = 'echappe';
    $sans = POLICE_SANS;
    $mono = POLICE_MONO;
    $quand = maintenantEnToutesLettres();
    $lignes = [];
    foreach ($infos as $etiquette => $valeur) {
        $lignes[] = '<tr><td valign="top" style="padding:4px 12px 4px 0;font-family:' . $mono . ';font-size:12px;letter-spacing:.06em;color:#5B6474;white-space:nowrap">' . $etiquette . '</td><td style="padding:4px 0;font-family:' . $sans . ';font-size:15px;color:#1D2433">' . $valeur . '</td></tr>';
    }
    $lignes = implode("\n      ", $lignes);
    $encadre = <<<HTML

<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px 0">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border:2px solid #C6A016;border-radius:8px">
  <tr><td style="padding:20px 24px">
    <p style="margin:0 0 12px;font-family:{$mono};font-size:12px;letter-spacing:.1em;color:#8A6D0B;font-weight:bold">COPIE · {$titre} · {$e($quand)}</p>
    <table role="presentation" cellpadding="0" cellspacing="0">
      {$lignes}
    </table>
    <p style="margin:12px 0 0;font-family:{$sans};font-size:13px;color:#5B6474">Répondre à ce mail écrit directement à {$e($qui)}. Le mail reçu suit, tel quel.</p>
  </td></tr>
</table>
</td></tr></table>
HTML;
    return preg_replace_callback('/<body[^>]*>/', fn ($m) => $m[0] . $encadre, $html, 1);
}

// Envoie le mail à la personne, puis sa copie à Koko. Renvoie '' si le mail est parti,
// sinon la raison. $copie reçoit cette raison et renvoie [objet, html].
function envoieAvecCopie(string $email, string $prenom, string $objet, string $html, string $etiquette, callable $copie): string
{
    $envoi = brevo('POST', '/smtp/email', [
        'sender' => EXPEDITEUR,
        'replyTo' => ['email' => EXPEDITEUR['email']],
        'to' => [destinataire($email, $prenom)],
        'subject' => $objet,
        'htmlContent' => $html,
        'tags' => [$etiquette],
    ]);
    signale('Envoi Brevo refusé', $envoi);
    $raison = $envoi['ok'] ? '' : "brevo {$envoi['statut']}";
    [$objetCopie, $htmlCopie] = $copie($raison);
    signale('Copie Brevo refusée', brevo('POST', '/smtp/email', [
        'sender' => EXPEDITEUR,
        'replyTo' => destinataire($email, $prenom),
        'to' => [['email' => EXPEDITEUR['email']]],
        'subject' => $objetCopie,
        'htmlContent' => $htmlCopie,
        'tags' => ["$etiquette-copie"],
    ]));
    return $raison;
}

function statutMail(string $raison): string
{
    return $raison === '' ? 'Envoyé' : '<b style="color:#A0563C">Non parti (' . echappe($raison) . ')</b>';
}

// Ajoute ou met à jour le contact dans les listes 3 et 4. 201 = contact créé,
// 204 = contact déjà connu : on garde alors son premier canal.
function ajouteContact(string $email, string $prenom, array $attributs, array $donnees): void
{
    $contact = brevo('POST', '/contacts', [
        'email' => $email,
        'attributes' => ($prenom !== '' ? ['PRENOM' => $prenom] : []) + $attributs,
        'listIds' => [LISTE_LIVE, LISTE_NEWSLETTER],
        'updateEnabled' => true,
    ]);
    signale('Contact Brevo refusé', $contact);
    if ($contact['statut'] === 201) {
        enregistreCanal($email, $donnees['canal'] ?? '', $donnees['campagne'] ?? '');
    }
}

// Adresse envoyée par la page, ou réponse d'erreur.
function exigeEmail(array $donnees): string
{
    $email = mb_strtolower(rogne(chaine($donnees['email'] ?? '')));
    if (!emailValide($email) || mb_strlen($email) > 200) {
        repondJson(['erreur' => 'Adresse mail invalide'], 400);
    }
    return $email;
}

// Anti-robot : un envoi moins d'une seconde après l'affichage du formulaire n'est pas humain.
// Pas de champ piège caché : la saisie automatique des navigateurs le remplissait, et de
// vraies visiteuses étaient prises pour des robots.
function tropRapide(array $donnees): bool
{
    $delai = $donnees['delai'] ?? null;
    return !(is_numeric($delai) && $delai >= 1000);
}
