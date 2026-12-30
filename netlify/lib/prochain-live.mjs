// Date du prochain live mensuel : 3e jeudi du mois, de 19h30 à 21h, heure de Paris.
// Sert à remplir la date dans le mail de confirmation (modèle Brevo n°25), sans intervention.
//
// Un live annulé ou déplacé se note ici, par mois :
//   "2027-08": null           pas de live ce mois-là, le mail annonce le suivant
//   "2027-05": "2027-05-27"   live déplacé, même horaire
export const EXCEPTIONS = {
  "2027-08": null, // pas de live en août 2027
};

const DEBUT = [19, 30];
const FIN = [21, 0];
const JOURS = ["dimanche", "lundi", "mardi", "mercredi", "jeudi", "vendredi", "samedi"];
const MOIS = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août",
  "septembre", "octobre", "novembre", "décembre"];

const deux = (n) => String(n).padStart(2, "0");

function troisiemeJeudi(annee, mois) {
  const premier = new Date(Date.UTC(annee, mois, 1)).getUTCDay();
  return 1 + ((4 - premier + 7) % 7) + 14;
}

// Heure de Paris vers UTC, heure d'été comprise.
function parisVersUtc(annee, mois, jour, [h, min]) {
  const suppose = Date.UTC(annee, mois, jour, h, min);
  const p = Object.fromEntries(new Intl.DateTimeFormat("en-GB", {
    timeZone: "Europe/Paris", hourCycle: "h23", year: "numeric", month: "numeric",
    day: "numeric", hour: "numeric", minute: "numeric",
  }).formatToParts(new Date(suppose)).map((x) => [x.type, Number(x.value)]));
  const decalage = Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute) - suppose;
  return new Date(suppose - decalage);
}

// Le live en cours reste « le prochain » jusqu'à sa fin.
export function prochainLive(maintenant = new Date(), exceptions = EXCEPTIONS) {
  for (let i = 0; i < 24; i++) {
    const ref = new Date(Date.UTC(maintenant.getUTCFullYear(), maintenant.getUTCMonth() + i, 1));
    let annee = ref.getUTCFullYear();
    let mois = ref.getUTCMonth();
    let jour = troisiemeJeudi(annee, mois);
    const cle = `${annee}-${deux(mois + 1)}`;
    if (cle in exceptions) {
      if (!exceptions[cle]) continue;
      [annee, mois, jour] = exceptions[cle].split("-").map(Number);
      mois -= 1;
    }
    const debut = parisVersUtc(annee, mois, jour, DEBUT);
    const fin = parisVersUtc(annee, mois, jour, FIN);
    if (fin > maintenant) return { annee, mois, jour, debut, fin };
  }
  return null;
}

// Paramètres du modèle Brevo.
export function parametresLive(maintenant, exceptions) {
  const live = prochainLive(maintenant, exceptions);
  if (!live) return {};
  const semaine = JOURS[new Date(Date.UTC(live.annee, live.mois, live.jour)).getUTCDay()];
  const jour = `${semaine} ${live.jour === 1 ? "1er" : live.jour} ${MOIS[live.mois]}`;
  const majuscule = jour[0].toUpperCase() + jour.slice(1);
  const compact = (d) => d.toISOString().replace(/[-:]|\.\d{3}/g, "");
  return {
    LIVE_JOUR: jour,
    LIVE_JOUR_MAJ: majuscule,
    LIVE_ANNEE: String(live.annee),
    LIVE_CAPITALES: `${jour} ${live.annee}`.toUpperCase(),
    LIVE_JOUR_URL: encodeURIComponent(jour),
    LIVE_AGENDA: `${compact(live.debut)}/${compact(live.fin)}`,
  };
}
