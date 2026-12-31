<?php
// Reçoit les compteurs de /mesure.js et les ajoute aux totaux du jour. Répond toujours 204 :
// une mesure manquée ne doit jamais se voir sur le site.

declare(strict_types=1);
require __DIR__ . '/_suivi.php';

function rien(): never
{
    http_response_code(204);
    header('Cache-Control: no-store');
    exit;
}

if (methode() !== 'POST') {
    repondJson(['erreur' => 'Méthode non autorisée'], 405);
}
exigeOrigine();
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 20000) {
    repondJson(['erreur' => 'Trop long'], 413);
}
$donnees = lisJson();

$navigateur = $_SERVER['HTTP_USER_AGENT'] ?? '';
if ($navigateur === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview|facebookexternalhit|monitor|curl|python/i', $navigateur) || estKoko()) {
    rien();
}

// La page doit exister sur le site.
$page = chaine($donnees['p'] ?? '');
$racine = dirname(__DIR__);
if ($page === '/merci' || $page === '/merci.html') {
    $page = '/merci/';
} elseif (!preg_match('~^/([a-z0-9-]+/)*$~D', $page) || !is_file($racine . $page . 'index.html')) {
    rien();
}

function mot(mixed $v, int $max): string
{
    return mb_substr(trim((string) preg_replace('/[\x00-\x1f|<>]+/u', ' ', chaine($v))), 0, $max);
}

$cles = [];
foreach (array_slice(is_array($donnees['e'] ?? null) ? $donnees['e'] : [], 0, 40) as $e) {
    if (!is_array($e)) {
        continue;
    }
    $e = array_values($e);
    $rang = str_pad((string) min(99, max(1, (int) chaine($e[1] ?? 1))), 2, '0', STR_PAD_LEFT);
    $cle = match ($e[0] ?? '') {
        'v' => ["v|$page"],
        'n' => ["n|$page", 'a|' . (preg_match('/Mobi|Android|iPhone|iPad/i', $navigateur) ? 'mobile' : 'ordinateur')],
        's' => ['s|' . canalCompte($e[1] ?? '') . '|' . canalPropre($e[2] ?? '', 100) . '|' . (empty($e[3]) ? 0 : 1)],
        'b' => ["b|$page|$rang|" . mot($e[2] ?? '', 70)],
        'w' => ["w|$page|" . mot($e[1] ?? '', 70) . '|' . mot($e[2] ?? '', 60)],
        'c' => ["c|$page|" . mot($e[1] ?? '', 70) . '|' . mot($e[2] ?? '', 60) . '|' . mot($e[3] ?? '', 80) . '|' . (empty($e[4]) ? 0 : 1)],
        'q' => ['q|' . mot($e[1] ?? '', 40) . '|' . str_pad((string) min(99, max(1, (int) chaine($e[2] ?? 1))), 2, '0', STR_PAD_LEFT) . '|' . mot($e[3] ?? '', 90)],
        'o' => ['o|' . mot($e[1] ?? '', 40) . '|' . canalCompte($e[2] ?? '') . '|' . (empty($e[3]) ? 0 : 1)],
        default => [],
    };
    array_push($cles, ...$cle);
}

function canalCompte(mixed $canal): string
{
    $c = canalPropre($canal, 40);
    return CANAL_ALIAS[$c] ?? $c;
}

if ($cles) {
    try {
        compte($cles);
    } catch (Throwable $x) {
        error_log('Suivi : ' . $x->getMessage());
    }
}
rien();
