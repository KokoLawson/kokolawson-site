// Canal d'arrivée d'un contact (youtube, linkedin, whatsapp...), partagé par les fonctions.
// Champs Brevo : CANAL_ARRIVEE (le canal) et CANAL_CAMPAGNE (marqueurs du lien, s'il y en a).
// Seul le premier canal compte : on n'écrit que pour un contact qui vient d'être créé.

const BREVO = "https://api.brevo.com/v3";
export const CANAL_INCONNU = "direct ou inconnu";
const ALIAS = { "lnkd.in": "linkedin", ig: "instagram", yt: "youtube", "youtu.be": "youtube", wa: "whatsapp" };

export function propre(texte, max = 60) {
  return String(texte ?? "").toLowerCase().replace(/[^a-z0-9 ._/-]/g, "").trim().slice(0, max);
}

export function attributsCanal(canal, campagne) {
  const c = propre(canal, 40);
  const detail = propre(campagne, 100);
  return { CANAL_ARRIVEE: ALIAS[c] || c || CANAL_INCONNU, ...(detail ? { CANAL_CAMPAGNE: detail } : {}) };
}

// Un échec ici ne doit jamais bloquer l'inscription ni l'envoi du mail.
export async function enregistreCanal(entetes, email, canal, campagne) {
  try {
    const rep = await fetch(`${BREVO}/contacts/${encodeURIComponent(email)}`, {
      method: "PUT",
      headers: entetes,
      body: JSON.stringify({ attributes: attributsCanal(canal, campagne) }),
    });
    if (!rep.ok) console.error("Canal Brevo refusé", rep.status, await rep.text());
  } catch (err) {
    console.error("Canal non enregistré", err?.message);
  }
}
