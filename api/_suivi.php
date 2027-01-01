<?php
// Page de suivi de Koko : rangement des compteurs et accès privé.
//
// Les données vivent dans « suivi-donnees », à la racine de l'hébergement, à côté de « www » :
// hors d'atteinte d'un navigateur et jamais touchées par une mise en ligne. Un fichier par jour,
// qui ne contient que des totaux : ni heure, ni adresse IP, ni identifiant, ni appareil précis.

declare(strict_types=1);
require_once __DIR__ . '/_commun.php';

const COOKIE_SUIVI = 'koko_suivi';
const MOIS_CONSERVES = 25;
const CLES_MAX = 4000;       // par jour : borne les envois fantaisistes
const LIEN_MINUTES = 15;
const SESSION_JOURS = 180;
const LIENS_PAR_HEURE = 5;

function dossierSuivi(): string
{
    $d = getenv('KOKO_SUIVI') ?: dirname(__DIR__, 2) . '/suivi-donnees';
    if (!is_dir($d) && !@mkdir($d, 0700, true) && !is_dir($d)) {
        error_log('Suivi : dossier de données impossible à créer');
        throw new RuntimeException('dossier de données absent');
    }
    return $d;
}

function jourParis(int $decalage = 0): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Europe/Paris')))->modify("$decalage days")->format('Y-m-d');
}

function lisFichier(string $chemin): array
{
    $t = is_file($chemin) ? json_decode((string) file_get_contents($chemin), true) : null;
    return is_array($t) ? $t : [];
}

// Lit, modifie et réécrit un fichier JSON sans que deux visites simultanées se gênent.
// L'écriture passe par un fichier provisoire : une coupure ne laisse jamais un fichier abîmé.
function modifieFichier(string $nom, callable $change): mixed
{
    $chemin = dossierSuivi() . '/' . $nom;
    $verrou = fopen(dossierSuivi() . '/verrou', 'c');
    if (!$verrou || !flock($verrou, LOCK_EX)) {
        throw new RuntimeException('verrou indisponible');
    }
    try {
        $donnees = lisFichier($chemin);
        $retour = $change($donnees);
        $provisoire = $chemin . '.tmp';
        $texte = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (file_put_contents($provisoire, $texte) !== strlen($texte) || !rename($provisoire, $chemin)) {
            throw new RuntimeException("écriture impossible : $nom");
        }
        return $retour;
    } finally {
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
}

function compte(array $cles): void
{
    $jour = jourParis();
    $nouveau = !is_file(dossierSuivi() . "/$jour.json");
    modifieFichier("$jour.json", function (array &$d) use ($cles): void {
        foreach ($cles as $cle) {
            if (isset($d[$cle]) || count($d) < CLES_MAX) {
                $d[$cle] = ($d[$cle] ?? 0) + 1;
            }
        }
    });
    if ($nouveau) {
        effaceAnciens();
    }
}

function effaceAnciens(): void
{
    $limite = (new DateTimeImmutable('now'))->modify('-' . MOIS_CONSERVES . ' months')->format('Y-m-d');
    foreach (glob(dossierSuivi() . '/????-??-??.json') ?: [] as $f) {
        if (basename($f, '.json') < $limite) {
            unlink($f);
        }
    }
    // Empreintes des plafonds d'envoi (_limites.php) : jamais gardées au-delà du jour même.
    if ((lisFichier(dossierSuivi() . '/limites.json')['jour'] ?? jourParis()) !== jourParis()) {
        @unlink(dossierSuivi() . '/limites.json');
    }
}

// ---- Accès : un lien à usage unique envoyé à contact@kokolawson.com, puis un cookie ----
// Les codes ne sont gardés que sous forme d'empreinte.

function encoreValides(array $codes): array
{
    return array_values(array_filter($codes, fn ($c) => ($c['fin'] ?? 0) > time()));
}

function estKoko(): bool
{
    $code = chaine($_COOKIE[COOKIE_SUIVI] ?? '');
    if ($code === '') {
        return false;
    }
    try {
        $sessions = encoreValides(lisFichier(dossierSuivi() . '/acces.json')['sessions'] ?? []);
    } catch (RuntimeException) {
        return false;
    }
    return in_array(hash('sha256', $code), array_column($sessions, 'h'), true);
}

// Crée un lien. Renvoie '' si trop de liens ont été demandés dans l'heure.
function creeLien(): string
{
    $code = bin2hex(random_bytes(32));
    return modifieFichier('acces.json', function (array &$d) use ($code): string {
        $d['demandes'] = array_values(array_filter($d['demandes'] ?? [], fn ($t) => $t > time() - 3600));
        if (count($d['demandes']) >= LIENS_PAR_HEURE) {
            return '';
        }
        $d['demandes'][] = time();
        $d['liens'] = encoreValides($d['liens'] ?? []);
        $d['liens'][] = ['h' => hash('sha256', $code), 'fin' => time() + LIEN_MINUTES * 60];
        return $code;
    });
}

// Échange un lien valide contre une session. Renvoie '' si le lien est inconnu, usé ou périmé.
function ouvreSession(string $lien): string
{
    $session = bin2hex(random_bytes(32));
    return modifieFichier('acces.json', function (array &$d) use ($lien, $session): string {
        $liens = encoreValides($d['liens'] ?? []);
        $h = hash('sha256', $lien);
        $d['liens'] = array_values(array_filter($liens, fn ($l) => $l['h'] !== $h));
        if (count($d['liens']) === count($liens)) {
            return '';
        }
        $d['sessions'] = encoreValides($d['sessions'] ?? []);
        $d['sessions'][] = ['h' => hash('sha256', $session), 'fin' => time() + SESSION_JOURS * 86400];
        return $session;
    });
}

function poseCookie(string $valeur, int $fin): void
{
    setcookie(COOKIE_SUIVI, $valeur, ['expires' => $fin, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

function fermeSession(): void
{
    $h = hash('sha256', chaine($_COOKIE[COOKIE_SUIVI] ?? ''));
    modifieFichier('acces.json', function (array &$d) use ($h): void {
        $d['sessions'] = array_values(array_filter($d['sessions'] ?? [], fn ($s) => $s['h'] !== $h));
    });
    poseCookie('', 1);
}
