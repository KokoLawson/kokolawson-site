<?php
// Date du prochain live mensuel : 3e jeudi du mois, de 19h30 à 21h, heure de Paris.
//
// Un live annulé ou déplacé se note toujours au même endroit : EXCEPTIONS, dans
// netlify/lib/prochain-live.mjs. Les rappels automatiques de Koko lisent aussi ce fichier,
// il reste donc la seule source, même sur OVH. Ne pas le supprimer.

declare(strict_types=1);

function exceptionsLive(): array
{
    $source = @file_get_contents(__DIR__ . '/../netlify/lib/prochain-live.mjs');
    $source = preg_replace('~//.*~', '', (string) $source);
    if (!preg_match('/EXCEPTIONS\s*=\s*\{(.*?)\}/s', $source, $bloc)) {
        error_log('EXCEPTIONS introuvable dans netlify/lib/prochain-live.mjs');
        return [];
    }
    preg_match_all('/"(\d{4}-\d{2})"\s*:\s*(?:null|"(\d{4}-\d{2}-\d{2})")/', $bloc[1], $m, PREG_SET_ORDER);
    $exceptions = [];
    foreach ($m as $e) {
        $exceptions[$e[1]] = $e[2] ?? null;
    }
    return $exceptions;
}

// Le live en cours reste « le prochain » jusqu'à sa fin.
function prochainLive(?DateTimeImmutable $maintenant = null, ?array $exceptions = null): ?array
{
    $paris = new DateTimeZone('Europe/Paris');
    $maintenant ??= new DateTimeImmutable('now');
    $exceptions ??= exceptionsLive();
    $mois = $maintenant->setTimezone(new DateTimeZone('UTC'))->modify('first day of this month');
    for ($i = 0; $i < 24; $i++, $mois = $mois->modify('+1 month')) {
        $cle = $mois->format('Y-m');
        $premier = (int) $mois->format('w');
        $date = sprintf('%s-%02d', $cle, 1 + ((4 - $premier + 7) % 7) + 14);
        if (array_key_exists($cle, $exceptions)) {
            if (!$exceptions[$cle]) {
                continue;
            }
            $date = $exceptions[$cle];
        }
        $debut = new DateTimeImmutable("$date 19:30", $paris);
        $fin = new DateTimeImmutable("$date 21:00", $paris);
        if ($fin > $maintenant) {
            return ['debut' => $debut, 'fin' => $fin];
        }
    }
    return null;
}

// Paramètres du modèle Brevo n°25.
function parametresLive(?DateTimeImmutable $maintenant = null, ?array $exceptions = null): array
{
    $live = prochainLive($maintenant, $exceptions);
    if (!$live) {
        return [];
    }
    $d = $live['debut'];
    $numero = $d->format('j') === '1' ? '1er' : $d->format('j');
    $jour = JOURS[(int) $d->format('w')] . " $numero " . MOIS[(int) $d->format('n') - 1];
    $compact = fn (DateTimeImmutable $x) => $x->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    return [
        'LIVE_JOUR' => $jour,
        'LIVE_JOUR_MAJ' => ucfirst($jour),
        'LIVE_ANNEE' => $d->format('Y'),
        'LIVE_CAPITALES' => mb_strtoupper($jour . ' ' . $d->format('Y')),
        'LIVE_JOUR_URL' => rawurlencode($jour),
        'LIVE_AGENDA' => $compact($live['debut']) . '/' . $compact($live['fin']),
    ];
}
