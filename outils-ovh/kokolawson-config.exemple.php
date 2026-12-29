<?php
// Modèle du fichier de clés. NE PAS écrire de vraie clé ici : ce dossier est public sur GitHub.
// Sur l'hébergement OVH, déposer une copie nommée « kokolawson-config.php » à la racine
// (à côté du dossier « www », jamais dedans), puis y coller les vraies valeurs.
return [
    'BREVO_API_KEY' => '',          // Brevo > SMTP et API > Clés API
    'TALLY_SIGNING_SECRET' => '',   // le même que celui enregistré dans Tally
    'BREVO_TEMPLATE_ID' => '',      // facultatif, 25 par défaut
    'BREVO_TEMPLATE_CERCLE' => '',  // facultatif, 33 par défaut
    'ORIGINE_TEST' => '',           // adresse provisoire OVH pendant les essais, vide ensuite
];
