<?php
// Relais Tally -> Brevo pour les inscriptions au Cercle (formulaire lbplNV). Il :
//   1. vérifie la signature Tally, pour que personne d'autre ne puisse déclencher d'envoi ;
//   2. envoie à la personne le mail avec le lien WhatsApp (modèle Brevo n°33) ;
//   3. envoie une copie à contact@kokolawson.com, pour que Koko sache qui arrive.
// Aucun contact n'est ajouté aux listes Brevo : le formulaire ne demande pas de consentement.
// Le texte du mail et le lien WhatsApp se modifient dans Brevo, sans toucher au site.

declare(strict_types=1);
require __DIR__ . '/_commun.php';

const MODELE_CERCLE = 33; // « Le Cercle - lien WhatsApp après inscription »

$champs = champsTally();
$email = emailTally($champs);
$prenom = prenomPropre(valeurTexte(champParLibelle($champs, '/pr[ée]nom/iu')));
$motif = implode(', ', choixRetenus(champParLibelle($champs, '/am[eè]ne/iu')));
$precision = valeurTexte(champ($champs, fn ($c) => ($c['type'] ?? '') === 'INPUT_TEXT' && empty($c['label'])));

// 200 et non 400 : une adresse mal saisie ne doit pas faire réessayer Tally en boucle.
if ($email === '') {
    error_log('Inscription au Cercle sans adresse mail valide');
    repondTexte('Email manquant ou invalide', 200);
}

$envoi = brevo('POST', '/smtp/email', [
    'templateId' => (int) reglage('BREVO_TEMPLATE_CERCLE') ?: MODELE_CERCLE,
    'to' => [destinataire($email, $prenom)],
    'params' => ['PRENOM' => $prenom],
    'tags' => ['cercle'],
]);
if (!$envoi['ok']) {
    // Un statut d'erreur fait réessayer Tally plus tard.
    signale('Envoi Brevo refusé', $envoi);
    repondTexte('Envoi refusé', 502);
}

// La copie : un échec ici ne compte pas, la personne a reçu son lien.
$koko = ['email' => 'contact@kokolawson.com', 'name' => 'Koko'];
signale('Copie Brevo refusée', brevo('POST', '/smtp/email', [
    'sender' => $koko,
    'to' => [$koko],
    'replyTo' => destinataire($email, $prenom),
    'subject' => 'Cercle : ' . ($prenom ?: $email) . ' a reçu le lien WhatsApp',
    'htmlContent' => copieHtml($prenom, $email, $motif, $precision),
    'tags' => ['cercle-copie'],
]));

repondTexte('OK', 200);

function copieHtml(string $prenom, string $email, string $motif, string $precision): string
{
    $ligne = fn (string $titre, string $valeur) => $valeur !== '' ? "<p><b>$titre :</b> " . echappe($valeur) . '</p>' : '';
    $lignes = $ligne('Prénom', $prenom) . $ligne('Adresse', $email) . $ligne("Ce qui l'amène", $motif) . $ligne('Précision', $precision);
    return <<<HTML
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouvelle inscription au Cercle</title></head>
<body style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1D2433;">
<p>Une personne vient de demander à rejoindre le Cercle. Elle a reçu le lien WhatsApp par mail.</p>
{$lignes}
<p>Répondre à ce mail lui écrit directement.</p>
</body></html>
HTML;
}
