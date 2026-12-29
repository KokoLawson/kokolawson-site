<?php
// Analyse complète de l'auto-diagnostic, envoyée par mail.
// La page /quiz/ affiche tout de suite le nom du profil et le score, puis appelle
// cette adresse avec le prénom, l'adresse et les situations cochées. Elle :
//   1. recalcule le profil à partir des situations (le texte du mail ne vient jamais du navigateur) ;
//   2. ajoute le contact aux listes Brevo 3 et 4 (la page annonce la newsletter sous le bouton),
//      avec son profil, son score, ses situations et la date du quiz (champs QUIZ_*) ;
//   3. envoie l'analyse par mail, sans parler des offres, puis une copie à Koko avec un encadré de suivi ;
//   4. renvoie l'analyse à la page, qui ne l'affiche en entier que si le mail n'a pas pu partir.
//
// Textes des profils et des situations : _donnees/quiz.json. Les seuils et les noms de profils
// sont repris dans /quiz/index.html : les garder identiques.
// Contrôle sans envoi : GET /api/resultat-quiz indique si la clé est présente et acceptée par Brevo.

declare(strict_types=1);
require __DIR__ . '/_commun.php';

$cle = reglage('BREVO_API_KEY');
if (methode() === 'GET') {
    if ($cle === '') {
        repondJson(['cle' => false], 200);
    }
    $compte = brevo('GET', '/account');
    repondJson(['cle' => true, 'brevo' => $compte['statut'], 'detail' => $compte['ok'] ? '' : mb_substr($compte['texte'], 0, 300)], 200);
}
if (methode() !== 'POST') {
    repondJson(['erreur' => 'Méthode non autorisée'], 405);
}
exigeOrigine();
$donnees = lisJson();
$email = exigeEmail($donnees);
$prenom = prenomPropre($donnees['prenom'] ?? '');

['situations' => $textes, 'profils' => $profils] = json_decode(file_get_contents(__DIR__ . '/_donnees/quiz.json'), true);

$coches = [];
foreach (is_array($donnees['coches'] ?? null) ? $donnees['coches'] : [] as $i) {
    if (is_numeric($i) && (int) $i == $i && isset($textes[(int) $i])) {
        $coches[(int) $i] = (int) $i;
    }
}
sort($coches);

$score = count($coches);
$profil = current(array_filter($profils, fn ($p) => $score <= $p['max']));
$situations = array_map(fn ($i) => $textes[$i], $coches);
$analyse = ['score' => $score, 'profil' => $profil, 'situations' => $situations];

// Envoi trop rapide : rien n'est envoyé ni enregistré, mais l'analyse revient à la page.
if (tropRapide($donnees)) {
    repondJson(['envoye' => false, 'raison' => 'rapide'] + $analyse, 200);
}
if ($cle === '') {
    error_log('Configuration incomplète : BREVO_API_KEY absent');
    repondJson(['envoye' => false, 'raison' => 'cle'] + $analyse, 200);
}

// Situations : numéros des cases cochées, de 1 à 12 dans l'ordre de la page. Un nouveau quiz écrase le précédent.
ajouteContact($email, $prenom, [
    'QUIZ_PROFIL' => $profil['nom'],
    'QUIZ_SCORE' => $score,
    'QUIZ_SITUATIONS' => implode(', ', array_map(fn ($i) => $i + 1, $coches)),
    'QUIZ_DATE' => gmdate('Y-m-d'),
], $donnees);

$html = mailQuiz($prenom, $score, $profil, $situations);
$raison = envoieAvecCopie($email, $prenom, "Ton profil d'invisibilité : {$profil['nom']}", $html, 'quiz',
    function (string $raison) use ($html, $email, $prenom, $score, $profil, $coches, $textes): array {
        $liste = implode('', array_map(fn ($i) => '<li value="' . ($i + 1) . '" style="margin:0 0 4px">' . echappe($textes[$i]) . '</li>', $coches));
        $qui = $prenom ?: $email;
        return ["Quiz : $qui · {$profil['nom']} ($score/12)", avecEncadre($html, 'NOUVEAU QUIZ', [
            'PRÉNOM' => echappe($prenom ?: 'non renseigné'),
            'ADRESSE' => echappe($email),
            'PROFIL' => echappe($profil['nom']) . " ($score/12)",
            'SITUATIONS' => $coches ? '<ol style="margin:0;padding-left:20px">' . $liste . '</ol>' : 'Aucune',
            'MAIL' => statutMail($raison),
        ], $qui)];
    });

repondJson(($raison === '' ? ['envoye' => true] : ['envoye' => false, 'raison' => $raison]) + $analyse, 200);

// Mail aux couleurs de la charte. Polices de secours (Georgia, Arial, Courier New) :
// les polices web ne chargent pas dans les messageries.
function mailQuiz(string $prenom, int $score, array $profil, array $situations): string
{
    $e = 'echappe';
    $etiquette = 'etiquetteMail';
    $serif = POLICE_SERIF;
    $sans = POLICE_SANS;
    $mono = POLICE_MONO;
    $site = SITE;
    $bonjour = $prenom !== '' ? ' ' . echappe($prenom) : '';
    $titreSituations = $situations ? '<p style="margin:0 0 6px;font-size:14px;color:#5B6474">Les situations que tu as reconnues :</p>' : '';
    $liste = $situations
        ? '<ul style="margin:0;padding-left:20px;color:#5B6474">' . implode('', array_map(fn ($s) => '<li style="margin:0 0 6px">' . echappe($s) . '</li>', $situations)) . '</ul>'
        : '<p style="margin:0;color:#5B6474">Tu n\'as coché aucune situation : chez toi, le mécanisme est discret. Ce qui suit t\'aide à le repérer le jour où il s\'active.</p>';

    $astuces = '';
    foreach ($profil['astuces'] as $i => $a) {
        $numero = $i + 1;
        $astuces .= <<<HTML

      <tr><td valign="top" style="width:30px;padding:0 0 14px;font-family:{$mono};font-size:14px;color:#8A6D0B;font-weight:bold">0{$numero}</td>
      <td style="padding:0 0 14px"><b style="color:#002060">{$e($a['titre'])}</b> {$e($a['texte'])}</td></tr>
HTML;
    }
    $questions = '';
    foreach ($profil['questions'] as $q) {
        $questions .= <<<HTML
<p style="margin:0 0 12px;font-family:{$serif};font-style:italic;font-size:17px;line-height:1.45;color:#002060">{$e($q)}</p>
HTML;
    }
    return <<<HTML
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F2EFE8">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2EFE8"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:8px;overflow:hidden">
  <tr><td style="background:#002060;padding:28px 30px">
    <p style="margin:0 0 10px;font-family:{$mono};font-size:12px;letter-spacing:.1em;color:#C6A016">AUTO-DIAGNOSTIC · TON PROFIL · {$score}/12</p>
    <p style="margin:0;font-family:{$serif};font-size:28px;line-height:1.2;color:#FFFFFF">{$e($profil['nom'])}</p>
  </td></tr>
  <tr><td style="padding:28px 30px;font-family:{$sans};font-size:15px;line-height:1.6;color:#1D2433">
    <p style="margin:0 0 16px">Bonjour{$bonjour},</p>
    <p style="margin:0 0 24px">Merci d'avoir pris ces deux minutes pour toi. Voici ton analyse, et de quoi avancer dès cette semaine.</p>

    {$etiquette("CE QUE TON PROFIL DIT DE TOI")}
    <p style="margin:0 0 18px">{$e($profil['texte'])}</p>
    {$titreSituations}
    <div style="margin:0 0 28px;font-size:14px">{$liste}</div>

    <div style="background:#002060;border-radius:6px;padding:20px 22px;margin:0 0 28px">
      <p style="margin:0 0 8px;font-family:{$mono};font-size:12px;letter-spacing:.1em;color:#C6A016;font-weight:bold">TON QUICK WIN DE LA SEMAINE</p>
      <p style="margin:0 0 8px;font-family:{$serif};font-size:21px;line-height:1.25;color:#FFFFFF">{$e($profil['quickWin']['titre'])}</p>
      <p style="margin:0;color:#F2EFE8">{$e($profil['quickWin']['texte'])}</p>
    </div>

    {$etiquette("TROIS ASTUCES POUR ALLER PLUS LOIN")}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px;font-family:{$sans};font-size:15px;line-height:1.6;color:#1D2433">{$astuces}</table>

    <div style="background:#F2EFE8;border-left:3px solid #A0563C;padding:18px 20px;margin:0 0 28px">
      {$etiquette("TROIS SÉRIES DE QUESTIONS À TE POSER", "#A0563C")}
      <p style="margin:0 0 14px;font-size:14px;color:#5B6474">Choisis-en une seule, et laisse-la travailler quelques jours. Les réponses viennent souvent quand on ne les cherche plus.</p>
      {$questions}
    </div>

    <p style="margin:0 0 24px">Samedi, tu recevras ma newsletter : un concept, une idée utilisable, une astuce applicable dès lundi. Et chaque 3ᵉ jeudi du mois, une invitation à mon live, où tu peux venir sans parler ni allumer ta caméra.</p>

    <p style="margin:0 0 12px">Avec gratitude,</p>
    <p style="margin:0;font-family:{$serif};font-size:17px;color:#002060">Koko</p>
    <p style="margin:2px 0 0;font-family:{$mono};font-size:12px;letter-spacing:.08em;color:#8A6D0B">JE MODÉLISE LA CONFIANCE_</p>
  </td></tr>
  <tr><td style="background:#F2EFE8;padding:14px 30px;font-family:{$sans};font-size:12px;line-height:1.5;color:#5B6474">
    Tu reçois ce mail parce que tu as demandé ton analyse sur kokolawson.com/quiz. Chaque newsletter contient un lien de désabonnement.<br>Koko Lawson Adoté · <a href="{$site}" style="color:#5B6474">kokolawson.com</a> · <a href="{$site}/mentions-legales/#confidentialite" style="color:#5B6474">Confidentialité</a>
  </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
}
