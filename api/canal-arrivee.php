<?php
// Canal d'arrivée des inscrits au formulaire newsletter (formulaire Brevo, qui n'accepte pas
// de champ supplémentaire). cookie-consent.js appelle cette adresse après le panneau de succès.
// Elle ne complète qu'un contact créé depuis moins de 15 minutes et sans canal, et répond
// toujours la même chose, pour ne jamais révéler si une adresse est inscrite.

declare(strict_types=1);
require __DIR__ . '/_commun.php';
require __DIR__ . '/_limites.php';

if (methode() !== 'POST') {
    repondJson(['erreur' => 'Méthode non autorisée'], 405);
}
exigeOrigine();
$donnees = lisJson();

$email = mb_strtolower(rogne(chaine($donnees['email'] ?? '')));
if (reglage('BREVO_API_KEY') === '') {
    error_log('Configuration incomplète : BREVO_API_KEY absent');
} elseif (mb_strlen($email) <= 200 && emailValide($email) && plafondAtteint(['canal' => [adresseIp(), PAR_IP]]) === '') {
    // Brevo peut mettre un instant à créer le contact.
    foreach ([0, 1500, 3000] as $attente) {
        usleep($attente * 1000);
        $rep = brevo('GET', '/contacts/' . rawurlencode($email));
        if ($rep['statut'] === 404) {
            continue;
        }
        signale('Lecture Brevo refusée', $rep);
        $contact = $rep['ok'] ? json_decode($rep['texte'], true) : null;
        $cree = strtotime((string) ($contact['createdAt'] ?? ''));
        if ($cree && time() - $cree < 15 * 60 && empty($contact['attributes']['CANAL_ARRIVEE'])) {
            enregistreCanal($email, $donnees['canal'] ?? '', $donnees['campagne'] ?? '');
        }
        break;
    }
}
repondJson(['recu' => true], 200);
