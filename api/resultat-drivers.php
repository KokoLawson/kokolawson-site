<?php
// Résultat complet du mini-test des drivers, envoyé par mail.
// La page /drivers/ affiche les 12 cartes, puis le driver dominant et les trois scores.
// Elle appelle ensuite cette adresse avec le prénom, l'adresse et les 12 réponses (0 à 3). Elle :
//   1. recalcule les scores et le driver dominant (le texte du mail ne vient jamais du navigateur) ;
//   2. ajoute le contact aux listes Brevo 3 et 4, avec son résultat (champs DRIVER_*) ;
//   3. envoie le résultat complet par mail, puis une copie à contact@kokolawson.com ;
//   4. renvoie le résultat à la page, qui ne l'affiche en entier que si le mail n'a pas pu partir.
//
// Textes : _donnees/drivers.json. Les affirmations, l'ordre des drivers et les seuils sont repris
// dans /drivers/index.html : les garder identiques.
// Texte source validé : Projets/Lead magnet drivers/mini-test-drivers.md.

declare(strict_types=1);
require __DIR__ . '/_commun.php';
require __DIR__ . '/_limites.php';

const REPONSES = ['Jamais', 'Parfois', 'Souvent', 'Presque toujours'];
const ORDRE = ['parfait', 'plaisir', 'fort'];
const SEUIL_DISCRET = 4; // 0 à 4 discret, 5 à 8 présent, 9 à 12 très présent

if (methode() !== 'POST') {
    repondJson(['erreur' => 'Méthode non autorisée'], 405);
}
exigeOrigine();
$donnees = lisJson();
$email = exigeEmail($donnees);
$prenom = prenomPropre($donnees['prenom'] ?? '');

$textes = json_decode(file_get_contents(__DIR__ . '/_donnees/drivers.json'), true);
$reponses = is_array($donnees['reponses'] ?? null) ? array_values($donnees['reponses']) : [];
$valides = array_filter($reponses, fn ($r) => is_numeric($r) && (int) $r == $r && $r >= 0 && $r <= 3);
if (count($reponses) !== count($textes['affirmations']) || count($valides) !== count($reponses)) {
    repondJson(['erreur' => 'Réponses incomplètes'], 400);
}
$reponses = array_map('intval', $reponses);
$resultat = calcule($reponses, $textes);

if (tropRapide($donnees)) {
    repondJson(['envoye' => false, 'raison' => 'rapide'] + $resultat, 200);
}
if (reglage('BREVO_API_KEY') === '') {
    error_log('Configuration incomplète : BREVO_API_KEY absent');
    repondJson(['envoye' => false, 'raison' => 'cle'] + $resultat, 200);
}
if (!envoiPermis($email)) {
    repondJson(['envoye' => false, 'raison' => 'limite'] + $resultat, 200);
}

// Un nouveau test écrase le précédent.
ajouteContact($email, $prenom, [
    'DRIVER_DOMINANT' => $resultat['titre'],
    'DRIVER_SCORES' => scoresTexte($resultat['scores']),
    'DRIVER_DATE' => gmdate('Y-m-d'),
], $donnees);

$html = mailDrivers($prenom, $resultat, $textes);
$objet = $resultat['discrets'] ? 'Tes drivers restent discrets'
    : (count($resultat['dominants']) > 1 ? 'Tes drivers dominants' : 'Ton driver dominant') . " : {$resultat['titre']}";
$raison = envoieAvecCopie($email, $prenom, $objet, $html, 'drivers',
    function (string $raison) use ($html, $email, $prenom, $resultat, $reponses, $textes): array {
        $detail = '';
        foreach ($textes['affirmations'] as $i => [$cle, $texte]) {
            $detail .= '<li style="margin:0 0 4px">' . echappe($texte) . ' <b>' . REPONSES[$reponses[$i]] . '</b> <span style="color:#5B6474">(' . $textes['drivers'][$cle]['nom'] . ')</span></li>';
        }
        $qui = $prenom ?: $email;
        $scores = scoresTexte($resultat['scores']);
        return ["Drivers : $qui · {$resultat['titre']} ($scores)", avecEncadre($html, 'NOUVEAU MINI-TEST DRIVERS', [
            'PRÉNOM' => echappe($prenom ?: 'non renseigné'),
            'ADRESSE' => echappe($email),
            'RÉSULTAT' => echappe($resultat['titre']),
            'SCORES' => echappe($scores),
            'RÉPONSES' => '<ol style="margin:0;padding-left:20px">' . $detail . '</ol>',
            'MAIL' => statutMail($raison),
        ], $qui)];
    });

repondJson(($raison === '' ? ['envoye' => true] : ['envoye' => false, 'raison' => $raison]) + $resultat, 200);

// Scores sur 12 par driver, driver(s) dominant(s), ou profil discret.
function calcule(array $reponses, array $textes): array
{
    $scores = ['parfait' => 0, 'plaisir' => 0, 'fort' => 0];
    foreach ($reponses as $i => $r) {
        $scores[$textes['affirmations'][$i][0]] += $r;
    }
    $max = max($scores);
    $discrets = $max <= SEUIL_DISCRET;
    $dominants = $discrets ? [] : array_values(array_filter(ORDRE, fn ($k) => $scores[$k] === $max));
    return [
        'scores' => $scores,
        'discrets' => $discrets,
        'dominants' => $dominants,
        'titre' => $discrets ? $textes['discrets']['nom'] : implode(' et ', array_map(fn ($k) => $textes['drivers'][$k]['nom'], $dominants)),
        'fiches' => array_map(fn ($k) => ['cle' => $k] + $textes['drivers'][$k], $dominants),
        'discret' => $discrets ? $textes['discrets'] : null,
    ];
}

function scoresTexte(array $s): string
{
    return "Parfait {$s['parfait']} · Plaisir {$s['plaisir']} · Fort {$s['fort']}";
}

function niveau(int $n): string
{
    return $n <= SEUIL_DISCRET ? 'discret' : ($n <= 8 ? 'présent' : 'très présent');
}

// Mail aux couleurs de la charte, polices de secours (les polices web ne chargent pas dans les messageries).
function mailDrivers(string $prenom, array $resultat, array $textes): string
{
    $e = 'echappe';
    $etiquette = fn (string $t, string $couleur = '#0F766E') => etiquetteMail($t, $couleur, 6);
    $serif = POLICE_SERIF;
    $sans = POLICE_SANS;
    $mono = POLICE_MONO;
    $site = SITE;
    ['scores' => $scores, 'discrets' => $discrets, 'fiches' => $fiches, 'titre' => $titre] = $resultat;
    $bonjour = $prenom !== '' ? ' ' . echappe($prenom) : '';

    $barres = '';
    foreach (ORDRE as $k) {
        $driver = $textes['drivers'][$k];
        $n = $scores[$k];
        $pct = round($n / 12 * 100);
        $niveau = niveau($n);
        $barres .= <<<HTML
<tr>
      <td style="padding:5px 10px 5px 0;font-family:{$sans};font-size:14px;color:#002060;white-space:nowrap">{$driver['emoji']} {$e($driver['nom'])}</td>
      <td style="padding:5px 0;width:100%"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td style="background:#C6A016;height:10px;width:{$pct}%;font-size:0;line-height:0;border-radius:5px 0 0 5px">&nbsp;</td>
        <td style="background:#E8E4DA;height:10px;font-size:0;line-height:0">&nbsp;</td></tr></table></td>
      <td style="padding:5px 0 5px 10px;font-family:{$mono};font-size:12px;color:#5B6474;white-space:nowrap">{$n}/12 · {$niveau}</td></tr>
HTML;
    }

    $fiche = function (array $f) use ($e, $etiquette, $serif, $mono): string {
        $pistes = implode('', array_map(fn ($p) => '<li style="margin:0 0 6px">' . echappe($p) . '</li>', $f['pistes']));
        return <<<HTML

    <div style="border-top:2px solid #C6A016;padding-top:18px;margin:0 0 26px">
      <p style="margin:0 0 14px;font-family:{$serif};font-size:24px;color:#002060">{$f['emoji']} {$e($f['nom'])}</p>
      {$etiquette("LE MESSAGE INTÉRIEUR")}<p style="margin:0 0 14px">{$e($f['message'])}</p>
      {$etiquette("LA QUESTION CACHÉE")}<p style="margin:0 0 14px">{$e($f['cachee'])}</p>
      {$etiquette("TA FORCE")}<p style="margin:0 0 14px">{$e($f['force'])}</p>
      {$etiquette("QUAND IL EN FAIT TROP")}<p style="margin:0 0 14px">{$e($f['trop'])}</p>
      {$etiquette("COMMENT LE REPÉRER")}<p style="margin:0 0 18px">{$e($f['reperer'])}</p>
      <div style="background:#F2EFE8;border-left:3px solid #C6A016;padding:14px 18px;margin:0 0 18px">
        {$etiquette("TA PERMISSION", "#8A6D0B")}
        <p style="margin:0;font-family:{$serif};font-style:italic;font-size:18px;color:#002060">{$e($f['permission'])}</p>
      </div>
      <div style="background:#002060;border-radius:6px;padding:18px 20px;margin:0 0 18px">
        <p style="margin:0 0 8px;font-family:{$mono};font-size:12px;letter-spacing:.1em;color:#C6A016;font-weight:bold">★ TON QUICK WIN DE LA SEMAINE</p>
        <p style="margin:0;color:#F2EFE8">{$e($f['quickWin'])}</p>
      </div>
      {$etiquette("DEUX AUTRES PISTES")}
      <ul style="margin:0 0 18px;padding-left:20px">{$pistes}</ul>
      <div style="background:#F2EFE8;border-left:3px solid #A0563C;padding:14px 18px">
        {$etiquette("TA QUESTION", "#A0563C")}
        <p style="margin:0;font-family:{$serif};font-style:italic;font-size:17px;color:#002060">{$e($f['question'])}</p>
      </div>
    </div>
HTML;
    };

    $blocDiscret = function (array $d) use ($e, $etiquette, $serif): string {
        return <<<HTML

    <div style="border-top:2px solid #C6A016;padding-top:18px;margin:0 0 26px">
      <p style="margin:0 0 14px;font-family:{$serif};font-size:24px;color:#002060">{$d['emoji']} {$e($d['nom'])}</p>
      {$etiquette("CE QUE ÇA VEUT DIRE")}<p style="margin:0 0 14px">{$e($d['texte'])}</p>
      {$etiquette("À OBSERVER")}<p style="margin:0 0 18px">{$e($d['observer'])}</p>
      <div style="background:#F2EFE8;border-left:3px solid #A0563C;padding:14px 18px">
        {$etiquette("TA QUESTION", "#A0563C")}
        <p style="margin:0;font-family:{$serif};font-style:italic;font-size:17px;color:#002060">{$e($d['question'])}</p>
      </div>
    </div>
HTML;
    };

    $detail = $discrets ? $blocDiscret($textes['discrets']) : implode('', array_map($fiche, $fiches));
    $intro = $discrets
        ? 'Voici ton résultat : aucun driver ne domine chez toi. Voici ce que ça veut dire, et quoi observer.'
        : (count($fiches) > 1
            ? "Deux drivers arrivent à égalité chez toi. Voici ce que chacun te dit, ce qu'il t'apporte, et de quoi avancer dès cette semaine."
            : "Voici ce que ton driver dominant te dit, ce qu'il t'apporte, et de quoi avancer dès cette semaine.");

    return <<<HTML
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F2EFE8">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2EFE8"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:8px;overflow:hidden">
  <tr><td style="background:#002060;padding:28px 30px">
    <p style="margin:0 0 10px;font-family:{$mono};font-size:12px;letter-spacing:.1em;color:#C6A016">MINI-TEST · TES DRIVERS</p>
    <p style="margin:0;font-family:{$serif};font-size:26px;line-height:1.2;color:#FFFFFF">{$e($titre)}</p>
  </td></tr>
  <tr><td style="padding:28px 30px;font-family:{$sans};font-size:15px;line-height:1.6;color:#1D2433">
    <p style="margin:0 0 16px">Bonjour{$bonjour},</p>
    <p style="margin:0 0 22px">Merci d'avoir pris ces deux minutes pour toi. {$intro}</p>

    {$etiquette("TES TROIS SCORES")}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 26px">{$barres}</table>

    {$detail}

    <p style="margin:0 0 24px">Samedi, tu recevras ma newsletter : un concept, une idée utilisable, une astuce applicable dès lundi. Et chaque 3ᵉ jeudi du mois, une invitation à mon live, où tu peux venir sans parler ni allumer ta caméra.</p>

    <p style="margin:0 0 12px">Avec gratitude,</p>
    <p style="margin:0;font-family:{$serif};font-size:17px;color:#002060">Koko</p>
    <p style="margin:2px 0 0;font-family:{$mono};font-size:12px;letter-spacing:.08em;color:#8A6D0B">JE MODÉLISE LA CONFIANCE_</p>
  </td></tr>
  <tr><td style="background:#F2EFE8;padding:14px 30px;font-family:{$sans};font-size:12px;line-height:1.5;color:#5B6474">
    Outil d'auto-observation inspiré des drivers de Taibi Kahler et des styles de travail de Julie Hay. Ce n'est pas un test scientifique.<br>
    Tu reçois ce mail parce que tu as demandé ton résultat sur kokolawson.com/drivers. Chaque newsletter contient un lien de désabonnement.<br>Koko Lawson Adoté · <a href="{$site}" style="color:#5B6474">kokolawson.com</a> · <a href="{$site}/mentions-legales/#confidentialite" style="color:#5B6474">Confidentialité</a>
  </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
}
