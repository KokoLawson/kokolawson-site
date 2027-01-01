<?php
// Plafonds d'envoi, pour qu'un robot ne puisse pas se servir des formulaires : inonder une
// adresse de mails signés Koko, remplir Brevo de faux contacts ou épuiser les envois du jour.
//
// Les adresses IP et mail ne sont gardées que sous forme d'empreinte, avec un sel tiré au
// hasard chaque jour, dans « limites.json » (dossier privé de _suivi.php). Ce fichier est
// effacé à la première visite du lendemain.

declare(strict_types=1);
require_once __DIR__ . '/_suivi.php';

const PAR_IP = 20;       // par jour ; assez large pour un atelier fait depuis un même réseau
const PAR_ADRESSE = 3;   // mails de résultat par jour vers une même adresse
const PAR_JOUR = 80;     // résultats par jour, soit 160 mails avec les copies, sur 300 chez Brevo

// $plafonds : ['nom' => [valeur, maximum]]. Compte le passage et renvoie '' s'il est permis,
// sinon le nom du plafond atteint. En cas de panne du stockage, on laisse passer.
function plafondAtteint(array $plafonds): string
{
    try {
        return modifieFichier('limites.json', function (array &$d) use ($plafonds): string {
            if (($d['jour'] ?? '') !== jourParis()) {
                $d = ['jour' => jourParis(), 'sel' => bin2hex(random_bytes(16)), 'n' => []];
            }
            $cles = [];
            foreach ($plafonds as $nom => [$valeur, $max]) {
                $cle = $nom . ':' . substr(hash_hmac('sha256', (string) $valeur, $d['sel']), 0, 24);
                if (($d['n'][$cle] ?? 0) >= $max) {
                    return $nom;
                }
                $cles[] = $cle;
            }
            foreach ($cles as $cle) {
                $d['n'][$cle] = ($d['n'][$cle] ?? 0) + 1;
            }
            return '';
        });
    } catch (Throwable $x) {
        error_log('Plafonds : ' . $x->getMessage());
        return '';
    }
}

// Plafond par connexion. Une adresse interne serait celle d'un relais d'OVH, commune à tous
// les visiteurs : dans ce cas on ne compte pas, les autres plafonds suffisent.
function plafondIp(string $nom, int $max): array
{
    $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    return $ip ? [$nom => [$ip, $max]] : [];
}

// Pour le quiz et les drivers. Quand le plafond du jour est atteint, Koko reçoit un seul mail.
function envoiPermis(string $email): bool
{
    $atteint = plafondAtteint(['jour' => ['envois', PAR_JOUR], 'adresse' => [$email, PAR_ADRESSE]] + plafondIp('ip', PAR_IP));
    if ($atteint === 'jour' && plafondAtteint(['alerte' => ['jour', 1]]) === '') {
        signale('Alerte refusée', brevo('POST', '/smtp/email', [
            'sender' => EXPEDITEUR,
            'to' => [['email' => EXPEDITEUR['email']]],
            'subject' => 'Ton site : beaucoup de tests aujourd\'hui, envois en pause',
            'htmlContent' => '<p>Le quiz et les drivers ont envoyé ' . PAR_JOUR . ' résultats aujourd\'hui. Par précaution, les envois par mail sont en pause jusqu\'à demain.</p><p>Les visiteurs voient toujours leur résultat complet sur la page, mais leur adresse n\'est pas enregistrée.</p><p>Si tu n\'as pas partagé tes tests à grande échelle aujourd\'hui, c\'est sans doute un robot.</p>',
            'tags' => ['alerte-site'],
        ]));
    }
    return $atteint === '';
}
