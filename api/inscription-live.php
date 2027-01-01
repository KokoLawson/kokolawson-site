<?php
// Relais Tally -> Brevo pour les inscriptions au live mensuel. Il :
//   1. vérifie la signature Tally, pour que personne d'autre ne puisse déclencher d'envoi ;
//   2. ajoute ou met à jour le contact dans Brevo selon sa réponse au consentement :
//      « Oui » : listes 3 « Communauté Koko » et 4 « Newsletter Koko » ;
//      « Non » : liste 11, sans newsletter ni invitation, et liste 12 pour recevoir les rappels
//      et le replay du live auquel la personne est inscrite ;
//      question absente du formulaire : liste 3, sauf si la personne avait déjà répondu « Non » ;
//   3. envoie le mail de confirmation à partir du modèle Brevo ;
//   4. envoie une copie à contact@kokolawson.com, avec la question posée pour le live.
// Le texte et le lien Meet se modifient dans Brevo, sans toucher au site.
// La date du live est calculée par _prochain-live.php et transmise au modèle.

declare(strict_types=1);
require __DIR__ . '/_commun.php';
require __DIR__ . '/_prochain-live.php';

const MODELE_LIVE = 25; // « Live mensuel - confirmation d'inscription »
const LISTE_NON = 11; // « Live - Non a la newsletter »
const LISTE_NON_INSCRITS = 12; // parmi elles, inscrites au live du mois
// Plus tôt, la liste 12 sert encore au replay du live précédent : elle est complétée
// au moment de programmer les rappels (Modeles lives/automatisation/rappels.py inscrits).
const JOURS_AVANT_LIVE = 21;

$champs = champsTally();
$email = emailTally($champs);
$prenom = prenomPropre(valeurTexte(champParLibelle($champs, '/pr[ée]nom/iu')));
$consentement = choixRetenus(champParLibelle($champs, '/consentement/i'));
$oui = (bool) preg_grep('/^oui/i', $consentement);
$non = !$oui && (bool) preg_grep('/^non/i', $consentement);
$experience = implode(', ', choixRetenus(champParLibelle($champs, '/exp[ée]rience/iu')));
// La question pour le live est le seul champ « texte long » des deux formulaires.
$question = valeurTexte(champ($champs, fn ($c) => ($c['type'] ?? '') === 'TEXTAREA'));

// 200 et non 400 : une adresse mal saisie ne doit pas faire réessayer Tally en boucle.
if ($email === '') {
    error_log('Inscription sans adresse mail valide');
    repondTexte('Email manquant ou invalide', 200);
}

[$ajouter, $retirer] = listesSelonReponse($email, $oui, $non);

// Le contact : un échec ici n'empêche pas l'envoi du mail, la réponse reste dans Tally.
$contact = brevo('POST', '/contacts', [
    'email' => $email,
    'attributes' => (object) ($prenom !== '' ? ['PRENOM' => $prenom] : []),
    'listIds' => $ajouter,
    'updateEnabled' => true,
]);
signale('Contact Brevo refusé', $contact);
// Brevo ne retire d'une liste que par une mise à jour ; inutile pour un contact qui vient d'être créé.
if ($contact['ok'] && $contact['statut'] !== 201 && $retirer) {
    signale('Retrait de liste refusé', brevo('PUT', '/contacts/' . rawurlencode($email), ['unlinkListIds' => $retirer]));
}
// Canal : champs cachés Tally « utm_source » et « utm_campaign », s'ils existent dans le formulaire.
if ($contact['statut'] === 201) {
    $cache = fn (string $nom) => valeurTexte(champ($champs, fn ($c) => ($c['label'] ?? '') === $nom));
    enregistreCanal($email, $cache('utm_source'), $cache('utm_campaign'));
}

$envoi = brevo('POST', '/smtp/email', [
    'templateId' => (int) reglage('BREVO_TEMPLATE_ID') ?: MODELE_LIVE,
    'to' => [destinataire($email, $prenom)],
    'params' => ['PRENOM' => $prenom] + parametresLive(),
]);
if (!$envoi['ok']) {
    // Un statut d'erreur fait réessayer Tally plus tard.
    signale('Envoi Brevo refusé', $envoi);
    repondTexte('Envoi refusé', 502);
}

// La copie : un échec ici ne compte pas, la personne a reçu sa confirmation.
$koko = ['email' => 'contact@kokolawson.com', 'name' => 'Koko'];
signale('Copie Brevo refusée', brevo('POST', '/smtp/email', [
    'sender' => $koko,
    'to' => [$koko],
    'replyTo' => destinataire($email, $prenom),
    'subject' => 'Live : inscription de ' . ($prenom ?: $email) . ' · ' . ($question !== '' ? 'avec une question' : 'sans question'),
    'htmlContent' => copieHtml($prenom, $email, $experience, $question, implode(', ', $consentement)),
    'tags' => ['live-copie'],
]));

repondTexte('OK', 200);

function copieHtml(string $prenom, string $email, string $experience, string $question, string $consentement): string
{
    $ligne = fn (string $titre, string $valeur) => $valeur !== '' ? "<p><b>$titre :</b> " . echappe($valeur) . '</p>' : '';
    $posee = $question !== ''
        ? '<p><b>Sa question :</b></p><p style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #C49A1A;background:#FAF9F5;">' . preg_replace('/\r?\n/', '<br>', echappe($question)) . '</p>'
        : '<p><b>Sa question :</b> aucune question posée.</p>';
    $lignes = $ligne('Prénom', $prenom) . $ligne('Adresse', $email) . $ligne('Expérience', $experience) . $ligne('Newsletter', $consentement);
    return <<<HTML
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouvelle inscription au live</title></head>
<body style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1D2433;">
<p>Une personne vient de s'inscrire au live. Elle a reçu la confirmation par mail.</p>
{$posee}
{$lignes}
<p>Répondre à ce mail lui écrit directement.</p>
</body></html>
HTML;
}

// La dernière réponse donnée l'emporte. Sans question posée, un « Non » précédent est conservé.
function listesSelonReponse(string $email, bool $oui, bool $non): array
{
    $live = prochainLive();
    $proche = $live && $live['debut']->getTimestamp() - time() <= JOURS_AVANT_LIVE * 86400;
    $listesNon = $proche ? [LISTE_NON, LISTE_NON_INSCRITS] : [LISTE_NON];
    if ($oui) {
        return [[LISTE_LIVE, LISTE_NEWSLETTER], [LISTE_NON, LISTE_NON_INSCRITS]];
    }
    if ($non) {
        return [$listesNon, [LISTE_LIVE, LISTE_NEWSLETTER]];
    }
    $connu = brevo('GET', '/contacts/' . rawurlencode($email));
    if ($connu['ok'] && in_array(LISTE_NON, json_decode($connu['texte'], true)['listIds'] ?? [], true)) {
        return [$listesNon, []];
    }
    return [[LISTE_LIVE], []];
}
