<?php
// Relais Tally -> Brevo pour les inscriptions au live mensuel. Il :
//   1. vérifie la signature Tally, pour que personne d'autre ne puisse déclencher d'envoi ;
//   2. ajoute ou met à jour le contact dans Brevo selon sa réponse au consentement :
//      « Oui » : listes 3 « Communauté Koko » et 4 « Newsletter Koko » ;
//      « Non » : liste 11, sans newsletter ni invitation, et liste 12 pour recevoir les rappels
//      et le replay du live auquel la personne est inscrite ;
//      question absente du formulaire : liste 3, sauf si la personne avait déjà répondu « Non » ;
//   3. envoie le mail de confirmation à partir du modèle Brevo.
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
$prenom = valeurTexte(champParLibelle($champs, '/pr[ée]nom/iu'));
$consentement = choixRetenus(champParLibelle($champs, '/consentement/i'));
$oui = (bool) preg_grep('/^oui/i', $consentement);
$non = !$oui && (bool) preg_grep('/^non/i', $consentement);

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
repondTexte('OK', 200);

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
