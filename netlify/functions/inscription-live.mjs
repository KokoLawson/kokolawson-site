// Relais Tally -> Brevo pour les inscriptions au live mensuel.
// Tally appelle cette fonction à chaque inscription (webhook). Elle :
//   1. vérifie la signature Tally, pour que personne d'autre ne puisse déclencher d'envoi ;
//   2. ajoute ou met à jour le contact dans Brevo selon sa réponse au consentement :
//      « Oui » : listes 3 « Communauté Koko » et 4 « Newsletter Koko » ;
//      « Non » : liste 11, sans newsletter ni invitation, et liste 12 pour recevoir les rappels
//      et le replay du live auquel la personne est inscrite ;
//      question absente du formulaire : liste 3, sauf si la personne avait déjà répondu « Non » ;
//   3. envoie le mail de confirmation à partir du modèle Brevo ;
//   4. envoie une copie à contact@kokolawson.com, avec la question posée pour le live.
// Le texte et le lien Meet se modifient dans Brevo, sans redéployer le site.
// La date du live est calculée ici (voir ../lib/prochain-live.mjs) et transmise au modèle.
//
// Variables d'environnement à régler dans Netlify (Site configuration > Environment variables) :
//   BREVO_API_KEY          clé API Brevo
//   TALLY_SIGNING_SECRET   secret de signature affiché dans Tally (Integrations > Webhooks)
//   BREVO_TEMPLATE_ID      facultatif, numéro du modèle Brevo à envoyer (par défaut ci-dessous)

import { Buffer } from "node:buffer";
import { createHmac, timingSafeEqual } from "node:crypto";
import process from "node:process";
import { enregistreCanal } from "../lib/canal.mjs";
import { parametresLive, prochainLive } from "../lib/prochain-live.mjs";

const MODELE_PAR_DEFAUT = 25; // « Live mensuel - confirmation d'inscription »
const LISTE_LIVE = 3;
const LISTE_NEWSLETTER = 4;
const LISTE_NON = 11; // « Live - Non a la newsletter »
const LISTE_NON_INSCRITS = 12; // parmi elles, inscrites au live du mois
// Plus tôt, la liste 12 sert encore au replay du live précédent : elle est complétée
// au moment de programmer les rappels (Modeles lives/automatisation/rappels.py inscrits).
const JOURS_AVANT_LIVE = 21;
const BREVO = "https://api.brevo.com/v3";
const KOKO = { email: "contact@kokolawson.com", name: "Koko" };

export const config = { path: "/api/inscription-live" };

export default async (req) => {
  if (req.method !== "POST") return new Response("Méthode non autorisée", { status: 405 });

  const cleBrevo = process.env.BREVO_API_KEY;
  const secretTally = process.env.TALLY_SIGNING_SECRET;
  if (!cleBrevo || !secretTally) {
    console.error("Configuration incomplète : BREVO_API_KEY ou TALLY_SIGNING_SECRET absent");
    return new Response("Configuration incomplète", { status: 500 });
  }

  const corps = await req.text();
  if (!signatureValide(corps, req.headers.get("tally-signature"), secretTally)) {
    return new Response("Signature invalide", { status: 401 });
  }

  let champs;
  try {
    champs = JSON.parse(corps).data.fields;
  } catch {
    return new Response("Contenu illisible", { status: 400 });
  }

  // Le champ « Mail » peut être un bloc Email ou un simple texte court selon le formulaire.
  const email = [
    champs.find((c) => c.type === "INPUT_EMAIL"),
    champs.find((c) => /mail/i.test(c.label || "")),
  ].map(valeurTexte).find((v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
  const prenom = valeurTexte(champs.find((c) => /pr[ée]nom/i.test(c.label || "")));
  const consentement = choixRetenus(champs.find((c) => /consentement/i.test(c.label || "")));
  const oui = consentement.some((t) => /^oui/i.test(t));
  const non = !oui && consentement.some((t) => /^non/i.test(t));

  const experience = choixRetenus(champs.find((c) => /exp[ée]rience/i.test(c.label || ""))).join(", ");
  // La question pour le live est le seul champ « texte long » des deux formulaires.
  const question = valeurTexte(champs.find((c) => c.type === "TEXTAREA"));

  // 200 et non 400 : une adresse mal saisie ne doit pas faire réessayer Tally en boucle.
  if (!email) {
    console.error("Inscription sans adresse mail valide");
    return new Response("Email manquant ou invalide", { status: 200 });
  }

  const entetes = { "api-key": cleBrevo, "content-type": "application/json", accept: "application/json" };

  const { ajouter, retirer } = await listesSelonReponse(entetes, email, oui, non);

  // Le contact : un échec ici n'empêche pas l'envoi du mail, la réponse reste dans Tally.
  const contact = await fetch(`${BREVO}/contacts`, {
    method: "POST",
    headers: entetes,
    body: JSON.stringify({
      email,
      attributes: prenom ? { PRENOM: prenom } : {},
      listIds: ajouter,
      updateEnabled: true,
    }),
  });
  if (!contact.ok) console.error("Contact Brevo refusé", contact.status, await contact.text());
  // Brevo ne retire d'une liste que par une mise à jour ; inutile pour un contact qui vient d'être créé.
  if (contact.ok && contact.status !== 201 && retirer.length) {
    const retrait = await fetch(`${BREVO}/contacts/${encodeURIComponent(email)}`, {
      method: "PUT",
      headers: entetes,
      body: JSON.stringify({ unlinkListIds: retirer }),
    });
    if (!retrait.ok) console.error("Retrait de liste refusé", retrait.status, await retrait.text());
  }
  // Canal : champs cachés Tally « utm_source » et « utm_campaign », s'ils existent dans le formulaire.
  if (contact.status === 201) {
    const cache = (nom) => valeurTexte(champs.find((c) => c.label === nom));
    await enregistreCanal(entetes, email, cache("utm_source"), cache("utm_campaign"));
  }

  const envoi = await fetch(`${BREVO}/smtp/email`, {
    method: "POST",
    headers: entetes,
    body: JSON.stringify({
      templateId: Number(process.env.BREVO_TEMPLATE_ID) || MODELE_PAR_DEFAUT,
      to: [prenom ? { email, name: prenom } : { email }],
      params: { PRENOM: prenom, ...parametresLive() },
    }),
  });
  if (!envoi.ok) {
    // Un statut d'erreur fait réessayer Tally plus tard.
    console.error("Envoi Brevo refusé", envoi.status, await envoi.text());
    return new Response("Envoi refusé", { status: 502 });
  }

  // La copie : un échec ici ne compte pas, la personne a reçu sa confirmation.
  try {
    const copie = await fetch(`${BREVO}/smtp/email`, {
      method: "POST",
      headers: entetes,
      body: JSON.stringify({
        sender: KOKO,
        to: [KOKO],
        replyTo: prenom ? { email, name: prenom } : { email },
        subject: `Live : inscription de ${prenom || email} · ${question ? "avec une question" : "sans question"}`,
        htmlContent: copieHtml({ prenom, email, experience, question, consentement: consentement.join(", ") }),
        tags: ["live-copie"],
      }),
    });
    if (!copie.ok) console.error("Copie Brevo refusée", copie.status, await copie.text());
  } catch (erreur) {
    console.error("Copie Brevo impossible", erreur);
  }

  return new Response("OK", { status: 200 });
};

// La dernière réponse donnée l'emporte. Sans question posée, un « Non » précédent est conservé.
async function listesSelonReponse(entetes, email, oui, non) {
  const live = prochainLive();
  const proche = live && live.debut - Date.now() <= JOURS_AVANT_LIVE * 86400000;
  const listesNon = proche ? [LISTE_NON, LISTE_NON_INSCRITS] : [LISTE_NON];
  if (oui) return { ajouter: [LISTE_LIVE, LISTE_NEWSLETTER], retirer: [LISTE_NON, LISTE_NON_INSCRITS] };
  if (non) return { ajouter: listesNon, retirer: [LISTE_LIVE, LISTE_NEWSLETTER] };
  try {
    const connu = await fetch(`${BREVO}/contacts/${encodeURIComponent(email)}`, { headers: entetes });
    if (connu.ok && (await connu.json()).listIds?.includes(LISTE_NON)) {
      return { ajouter: listesNon, retirer: [] };
    }
  } catch (erreur) {
    console.error("Lecture du contact impossible", erreur);
  }
  return { ajouter: [LISTE_LIVE], retirer: [] };
}

function copieHtml({ prenom, email, experience, question, consentement }) {
  const ligne = (titre, valeur) => (valeur ? `<p><b>${titre} :</b> ${echapper(valeur)}</p>` : "");
  const posee = question
    ? `<p><b>Sa question :</b></p><p style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #C49A1A;background:#FAF9F5;">${echapper(question).replace(/\r?\n/g, "<br>")}</p>`
    : "<p><b>Sa question :</b> aucune question posée.</p>";
  return `<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouvelle inscription au live</title></head>
<body style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1D2433;">
<p>Une personne vient de s'inscrire au live. Elle a reçu la confirmation par mail.</p>
${posee}
${ligne("Prénom", prenom)}${ligne("Adresse", email)}${ligne("Expérience", experience)}${ligne("Newsletter", consentement)}
<p>Répondre à ce mail lui écrit directement.</p>
</body></html>`;
}

function echapper(texte) {
  return String(texte).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function signatureValide(corps, signature, secret) {
  if (!signature) return false;
  const attendue = Buffer.from(createHmac("sha256", secret).update(corps).digest("base64"));
  const recue = Buffer.from(signature);
  return attendue.length === recue.length && timingSafeEqual(attendue, recue);
}

function valeurTexte(champ) {
  return typeof champ?.value === "string" ? champ.value.trim() : "";
}

// Tally renvoie les identifiants des options cochées, on les traduit en libellés.
function choixRetenus(champ) {
  if (typeof champ?.value === "boolean") return champ.value ? ["Oui"] : [];
  if (!champ || !Array.isArray(champ.value)) return [];
  const options = champ.options || [];
  return champ.value.map((id) => options.find((o) => o.id === id)?.text || String(id));
}
