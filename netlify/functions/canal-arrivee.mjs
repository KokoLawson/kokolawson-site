// Canal d'arrivée des inscrits au formulaire newsletter (formulaire Brevo, qui n'accepte pas
// de champ supplémentaire). cookie-consent.js appelle cette fonction après le panneau de succès.
// Elle ne complète qu'un contact créé depuis moins de 15 minutes et sans canal, et répond
// toujours la même chose, pour ne jamais révéler si une adresse est inscrite.

import process from "node:process";
import { enregistreCanal } from "../lib/canal.mjs";

const BREVO = "https://api.brevo.com/v3";
const RECENT = 15 * 60 * 1000;
const ATTENTES = [0, 1500, 3000]; // Brevo peut mettre un instant à créer le contact

export const config = { path: "/api/canal-arrivee" };

export default async (req) => {
  if (req.method !== "POST") return json({ erreur: "Méthode non autorisée" }, 405);

  const origine = req.headers.get("origin") || "";
  if (!/^https:\/\/(www\.)?kokolawson\.com$|^https:\/\/[\w-]+(--[\w-]+)?\.netlify\.app$/.test(origine)) {
    return json({ erreur: "Origine refusée" }, 403);
  }

  let donnees;
  try {
    donnees = await req.json();
  } catch {
    return json({ erreur: "Contenu illisible" }, 400);
  }

  const email = String(donnees?.email || "").trim().toLowerCase();
  const cleBrevo = process.env.BREVO_API_KEY;
  if (!cleBrevo) console.error("Configuration incomplète : BREVO_API_KEY absent");
  if (!cleBrevo || email.length > 200 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return json({ recu: true }, 200);

  const entetes = { "api-key": cleBrevo, "content-type": "application/json", accept: "application/json" };
  try {
    for (const attente of ATTENTES) {
      if (attente) await new Promise((r) => setTimeout(r, attente));
      const rep = await fetch(`${BREVO}/contacts/${encodeURIComponent(email)}`, { headers: entetes });
      if (rep.status === 404) continue;
      if (!rep.ok) { console.error("Lecture Brevo refusée", rep.status); break; }
      const contact = await rep.json();
      const recent = Date.now() - new Date(contact.createdAt).getTime() < RECENT;
      if (recent && !contact.attributes?.CANAL_ARRIVEE) {
        await enregistreCanal(entetes, email, donnees.canal, donnees.campagne);
      }
      break;
    }
  } catch (err) {
    console.error("Canal non enregistré", err?.message);
  }
  return json({ recu: true }, 200);
};

function json(objet, status) {
  return new Response(JSON.stringify(objet), { status, headers: { "content-type": "application/json; charset=utf-8" } });
}
