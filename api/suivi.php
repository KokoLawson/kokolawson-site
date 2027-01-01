<?php
// Page de suivi de Koko, à l'adresse /suivi/. Entrée par un lien reçu sur contact@kokolawson.com.

declare(strict_types=1);
require __DIR__ . '/_suivi.php';
require __DIR__ . '/_limites.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

const PAGES = ['/' => 'Accueil', '/accompagnement/' => 'L\'accompagnement', '/articles/' => 'Articles',
    '/articles/rien-ne-change-au-bureau/' => 'Article : rien ne change au bureau', '/atelier/' => 'Atelier',
    '/atelier/confirmation/' => 'Atelier, confirmation', '/drivers/' => 'Test des drivers', '/live/' => 'Live',
    '/mentions-legales/' => 'Mentions légales', '/merci/' => 'Merci', '/newsletter/' => 'Newsletter',
    '/porte-sens/' => 'Porte : le sens', '/porte-tournant/' => 'Porte : le tournant', '/porte-visibilite/' => 'Porte : la visibilité',
    '/quiz/' => 'Quiz', '/ressources/' => 'Ressources', '/seance-decouverte/' => 'Séance Découverte', '/temoignages/' => 'Témoignages'];

// ---- Actions ----

if (methode() === 'POST') {
    exigeOrigine();
    $action = chaine($_POST['action'] ?? '');
    if ($action === 'lien') {
        $code = plafondAtteint(['suivi' => [adresseIp(), 10]]) === '' ? creeLien() : '';
        if ($code === '') {
            affiche('entree', ['message' => 'Plusieurs liens ont déjà été demandés. Réessaie un peu plus tard.']);
        }
        $rep = brevo('POST', '/smtp/email', [
            'sender' => EXPEDITEUR,
            'to' => [['email' => EXPEDITEUR['email']]],
            'subject' => 'Ton lien pour ouvrir ta page de suivi',
            'htmlContent' => mailLien((reglage('ORIGINE_TEST') ?: SITE) . '/suivi/?cle=' . $code),
            'tags' => ['suivi-lien'],
        ]);
        signale('Lien de suivi refusé', $rep);
        affiche('entree', ['message' => $rep['ok']
            ? 'C\'est parti. Ouvre le mail reçu sur contact@kokolawson.com : le lien est valable ' . LIEN_MINUTES . ' minutes.'
            : 'Le mail n\'a pas pu partir. Réessaie dans un instant.']);
    }
    if ($action === 'entrer') {
        $session = ouvreSession(chaine($_POST['cle'] ?? ''));
        if ($session === '') {
            affiche('entree', ['message' => 'Ce lien a déjà servi ou n\'est plus valable. Demandes-en un nouveau.']);
        }
        poseCookie($session, time() + SESSION_JOURS * 86400);
    } elseif ($action === 'sortir' && estKoko()) {
        fermeSession();
    }
    header('Location: /suivi/', true, 303);
    exit;
}

if (!estKoko()) {
    if (isset($_GET['donnees']) || isset($_GET['brevo'])) {
        repondJson(['erreur' => 'Accès réservé'], 401);
    }
    $cle = chaine($_GET['cle'] ?? '');
    affiche('entree', preg_match('/^[0-9a-f]{64}$/D', $cle) ? ['cle' => $cle] : []);
}

$jours = in_array((int) ($_GET['jours'] ?? 30), [7, 30, 90, 365], true) ? (int) ($_GET['jours'] ?? 30) : 30;
if (isset($_GET['donnees'])) {
    repondJson(resume($jours), 200);
}
if (isset($_GET['brevo'])) {
    repondJson(chiffresBrevo($jours), 200);
}
affiche('page');

function affiche(string $vue, array $v = []): never
{
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . "/_suivi-$vue.php";
    exit;
}

function mailLien(string $lien): string
{
    $sans = POLICE_SANS;
    $min = LIEN_MINUTES;
    return <<<HTML
<!DOCTYPE html><html lang="fr"><body style="margin:0;padding:32px 16px;background:#FAF9F6;font-family:{$sans};color:#1D2433">
<table role="presentation" align="center" width="100%" style="max-width:520px;background:#FFFFFF;border-radius:8px"><tr><td style="padding:28px">
<p style="margin:0 0 16px;font-size:16px;line-height:1.6">Voici ton lien pour ouvrir ta page de suivi. Il sert une seule fois et reste valable {$min} minutes.</p>
<p style="margin:0 0 16px"><a href="{$lien}" style="display:inline-block;background:#C6A016;color:#001640;font-weight:bold;padding:13px 26px;border-radius:4px;text-decoration:none">Ouvrir mon suivi</a></p>
<p style="margin:0;font-size:13px;color:#5B6474">Si tu n'as rien demandé, ignore ce mail : sans ce lien, personne ne peut entrer.</p>
</td></tr></table></body></html>
HTML;
}

// ---- Chiffres du site ----

function cumul(string $du, string $au): array
{
    $total = [];
    $serie = [];
    for ($j = new DateTimeImmutable($du); ($jour = $j->format('Y-m-d')) <= $au; $j = $j->modify('+1 day')) {
        $n = 0;
        foreach (lisFichier(dossierSuivi() . "/$jour.json") as $cle => $combien) {
            $total[$cle] = ($total[$cle] ?? 0) + $combien;
            if (str_starts_with($cle, 'n|')) {
                $n += $combien;
            }
        }
        $serie[] = ['j' => $jour, 'n' => $n];
    }
    return [$total, $serie];
}

function classe(array $total): array
{
    $r = ['vues' => 0, 'arrivees' => 0, 'mobile' => 0, 'sources' => [], 'entrees' => [], 'pages' => [], 'formulaires' => [], 'objectifs' => []];
    foreach ($total as $cle => $n) {
        $p = explode('|', (string) $cle);
        switch ($p[0]) {
            case 'v':
                $r['vues'] += $n;
                $r['pages'][$p[1]]['vues'] = $n;
                break;
            case 'n':
                $r['arrivees'] += $n;
                $r['entrees'][$p[1]] = $n;
                break;
            case 'a':
                $r['mobile'] += $p[1] === 'mobile' ? $n : 0;
                break;
            case 's':
                $r['sources'][] = ['canal' => $p[1], 'campagne' => $p[2], 'accord' => (int) $p[3], 'n' => $n];
                break;
            case 'b':
                // Un bloc déplacé dans la page garde son nom : on additionne et on retient son dernier rang.
                $b = &$r['pages'][$p[1]]['blocs'][$p[3]];
                $b = ['rang' => (int) $p[2], 'n' => ($b['n'] ?? 0) + $n];
                unset($b);
                break;
            case 'w':
                $r['pages'][$p[1]]['boutons'][$p[2] . '|' . $p[3]]['vu'] = $n;
                break;
            case 'c':
                $b = &$r['pages'][$p[1]]['boutons'][$p[2] . '|' . $p[3]];
                $b['clics'] = ($b['clics'] ?? 0) + $n;
                $b['vers'] = $p[4];
                $b['bouton'] = (int) $p[5];
                unset($b);
                break;
            case 'q':
                $r['formulaires'][$p[1]][(int) $p[2]] = ['nom' => $p[3], 'n' => ($r['formulaires'][$p[1]][(int) $p[2]]['n'] ?? 0) + $n];
                break;
            case 'o':
                $r['objectifs'][] = ['nom' => $p[1], 'canal' => $p[2], 'accord' => (int) $p[3], 'n' => $n];
                break;
        }
    }
    return $r;
}

function resume(int $jours): array
{
    $fichiers = array_map(fn ($f) => basename($f, '.json'), glob(dossierSuivi() . '/????-??-??.json') ?: []);
    $debut = $fichiers ? min($fichiers) : null;
    [$total, $serie] = cumul(jourParis(1 - $jours), jourParis());
    [$avant] = cumul(jourParis(1 - 2 * $jours), jourParis(-$jours));
    $a = classe($avant);
    // La comparaison n'a de sens que si la période d'avant a été mesurée en entier.
    $comparable = $debut !== null && $debut <= jourParis(1 - 2 * $jours);
    return classe($total) + [
        'jours' => $jours, 'debut' => $debut, 'serie' => $serie, 'noms' => PAGES,
        'exemple' => is_file(dossierSuivi() . '/EXEMPLE'),
        'avant' => $comparable ? ['vues' => $a['vues'], 'arrivees' => $a['arrivees'], 'objectifs' => $a['objectifs']] : null,
    ];
}

// ---- Chiffres Brevo : uniquement des totaux, gardés une heure ----

function chiffresBrevo(int $jours): array
{
    if (is_file(dossierSuivi() . '/EXEMPLE')) {
        return lisFichier(dossierSuivi() . '/exemple-brevo.json');
    }
    $nom = "brevo-$jours.json";
    $garde = lisFichier(dossierSuivi() . "/$nom");
    if (($garde['le'] ?? 0) > time() - 3600) {
        return $garde;
    }
    $depuis = rawurlencode(jourParis(1 - $jours) . 'T00:00:00.000Z');
    $canaux = [];
    $lu = 0;
    do {
        $rep = brevo('GET', "/contacts?limit=500&offset=$lu&createdSince=$depuis");
        $d = json_decode($rep['texte'], true);
        if (!$rep['ok'] || !is_array($d)) {
            signale('Suivi : contacts Brevo', $rep);
            return ['erreur' => true];
        }
        foreach ($d['contacts'] as $c) {
            $canal = chaine($c['attributes']['CANAL_ARRIVEE'] ?? '') ?: 'non renseigné';
            $canaux[$canal] = ($canaux[$canal] ?? 0) + 1;
        }
        $lu += count($d['contacts']);
    } while ($d['contacts'] && $lu < min(5000, (int) $d['count']));
    arsort($canaux);
    $rep = brevo('GET', '/emailCampaigns?status=sent&limit=4&sort=desc&statistics=globalStats');
    signale('Suivi : campagnes Brevo', $rep);
    $mails = [];
    foreach (json_decode($rep['texte'], true)['campaigns'] ?? [] as $m) {
        $s = $m['statistics']['globalStats'] ?? [];
        $mails[] = ['nom' => chaine($m['name'] ?? ''), 'le' => substr(chaine($m['sentDate'] ?? ''), 0, 10),
            'recus' => (int) ($s['delivered'] ?? 0), 'ouverts' => (int) ($s['uniqueViews'] ?? 0),
            'clics' => (int) ($s['uniqueClicks'] ?? 0), 'departs' => (int) ($s['unsubscriptions'] ?? 0)];
    }
    $r = ['le' => time(), 'nouveaux' => $lu, 'canaux' => $canaux, 'mails' => $mails];
    modifieFichier($nom, function (array &$d) use ($r): void {
        $d = $r;
    });
    return $r;
}
