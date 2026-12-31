<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Mon suivi · kokolawson.com</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;1,9..144,500&family=Hanken+Grotesk:wght@400;500;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/style.css">
<style>
  body{font-size:16px;line-height:1.55}
  .haut{background:var(--navy);color:#fff;padding:30px 0 26px}
  .haut .wrap{display:flex;flex-wrap:wrap;gap:18px 32px;align-items:end;justify-content:space-between}
  .haut h1{font-size:32px;line-height:1.2}.haut h1 em{color:var(--gold)}
  .haut p{color:#b9c3dd;font-size:14.5px;margin-top:4px}
  .choix{display:flex;gap:4px;background:var(--navy-deep);padding:4px;border-radius:6px}
  .choix button{font:500 14.5px var(--sans);color:#b9c3dd;background:none;border:0;border-radius:4px;padding:8px 14px;cursor:pointer}
  .choix button[aria-pressed=true]{background:#fff;color:var(--navy);font-weight:700}
  .choix button:focus-visible,select:focus-visible,summary:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
  main section{padding:44px 0 0}main{padding-bottom:70px;transition:opacity .15s}main.attend{opacity:.45}
  main h2{font-size:25px;margin-bottom:4px}
  .sous{color:var(--muted);max-width:70ch;margin-bottom:20px}
  .carte{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:22px 24px}
  .exemple{background:var(--gold);color:var(--navy-deep);font-weight:700;text-align:center;padding:10px 20px}
  .lecons{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:16px}
  .lecons h3{font:700 15px var(--sans);color:var(--navy);margin-bottom:10px;display:flex;gap:8px;align-items:center}
  .lecons li{list-style:none;padding:10px 0;border-top:1px solid var(--line)}.lecons li:first-child{border:0;padding-top:0}
  .tuiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-top:16px}
  .tuiles .n{font:700 38px/1.1 var(--sans);color:var(--navy);display:block;margin:4px 0}
  .tuiles .t{font-weight:500}.tuiles .d{color:var(--muted);font-size:14px}
  .jours{display:flex;align-items:flex-end;gap:2px;height:130px;border-bottom:1px solid var(--line);margin-top:14px}
  .jours div{flex:1;height:100%;display:flex;align-items:flex-end;justify-content:center;cursor:default;min-width:0}
  .jours i{display:block;width:100%;max-width:24px;background:var(--teal);border-radius:4px 4px 0 0;min-height:0}
  .jours div:hover i,.jours div:focus i{background:var(--navy)}.jours div:focus{outline:0}
  .axe{display:flex;justify-content:space-between;color:var(--muted);font-size:13px;margin-top:6px}
  #lejour{min-height:1.5em;color:var(--ink);font-weight:500}
  .chemin{display:grid;grid-template-columns:repeat(4,1fr);gap:2px}
  .chemin>div{background:var(--card);padding:18px 20px;position:relative;border:1px solid var(--line)}
  .chemin>div:first-child{border-radius:8px 0 0 8px}.chemin>div:last-child{border-radius:0 8px 8px 0}
  .chemin b{display:block;font-size:28px;color:var(--navy);line-height:1.2}
  .chemin small{color:var(--muted);font-size:14px}
  .barres>div{display:grid;grid-template-columns:36% 1fr 74px;gap:4px 16px;align-items:center;padding:5px 0}
  .barres .l{overflow-wrap:anywhere;line-height:1.35}.barres .p{background:var(--cream);border-radius:0 4px 4px 0;height:16px}
  .barres .p i{display:block;height:16px;background:var(--teal);border-radius:0 4px 4px 0}
  .barres .v{font-variant-numeric:tabular-nums;font-weight:500;text-align:right;white-space:nowrap}
  .barres .chute{display:block;color:var(--argile);font-weight:700;font-size:14.5px;border-top:2px solid var(--argile);padding:5px 0 7px}
  .barres .apres .p i{background:#9fc4c0}
  .outil{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:18px}
  select{font:500 15px var(--sans);color:var(--ink);background:#fff;border:1px solid #b9b3a4;border-radius:4px;padding:9px 12px;max-width:100%}
  .cadre{overflow-x:auto}
  table{width:100%;border-collapse:collapse;font-size:15px}
  th{text-align:left;font-weight:500;color:var(--muted);font-size:13.5px;padding:0 14px 8px 0;border-bottom:1px solid var(--line);vertical-align:bottom}
  td{padding:10px 14px 10px 0;border-bottom:1px solid var(--line);vertical-align:top}tr:last-child td{border-bottom:0}
  .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
  td small{display:block;color:var(--muted);font-size:13.5px}
  .etat{white-space:nowrap;font-weight:500;font-size:14px}.ok{color:var(--teal)}.non{color:var(--argile)}.bof{color:var(--muted)}
  .vide{color:var(--muted)}.note{color:var(--muted);font-size:14px;margin-top:14px;max-width:80ch}
  .deux{display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:16px}
  .deux h3{font:700 16px var(--sans);color:var(--navy);margin-bottom:14px}
  details{margin-top:16px}summary{cursor:pointer;font-weight:500;color:var(--teal)}details ul{margin:12px 0 0 20px;max-width:80ch}details li{margin-bottom:6px}
  .fin{margin-top:36px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;color:var(--muted);font-size:14px}
  .fin button{background:none;border:0;color:var(--teal);font:500 14px var(--sans);cursor:pointer;text-decoration:underline}
  @media(max-width:640px){.chemin{grid-template-columns:1fr}.chemin>div,.chemin>div:first-child,.chemin>div:last-child{border-radius:6px}
    .barres>div{grid-template-columns:1fr auto}.barres .p{grid-column:1/-1;grid-row:2}
    #boutons th:nth-child(4),#boutons td:nth-child(4){display:none}
    .carte{padding:18px 16px}.deux{grid-template-columns:1fr}.haut h1{font-size:27px}.choix button{padding:8px 11px}}
</style>
</head>
<body>
<div id="exemple" class="exemple" hidden>Exemple : tous les chiffres de cette page sont fictifs.</div>
<header class="haut"><div class="wrap">
  <div><h1>Mon <em>suivi</em></h1><p id="periode">Chargement…</p></div>
  <div class="choix" role="group" aria-label="Période">
    <button data-j="7">7 jours</button><button data-j="30">30 jours</button><button data-j="90">3 mois</button><button data-j="365">1 an</button>
  </div>
</div></header>

<main class="wrap attend">
  <section>
    <h2>En un coup d'œil</h2>
    <p class="sous" id="etat"></p>
    <div class="lecons" id="lecons"></div>
    <div class="tuiles" id="tuiles"></div>
  </section>

  <section>
    <h2>Le chemin jusqu'à toi</h2>
    <p class="sous">De l'arrivée sur le site au clic pour réserver sa Séance Découverte.</p>
    <div class="chemin" id="chemin"></div>
  </section>

  <section>
    <h2>👀 Qui arrive, et d'où</h2>
    <p class="sous" id="source-sous"></p>
    <div class="carte">
      <p id="lejour" aria-live="polite"></p>
      <div class="jours" id="jours"></div><div class="axe" id="axe"></div>
    </div>
    <div class="carte cadre" style="margin-top:16px" id="sources"></div>
    <div class="deux" style="margin-top:16px">
      <div class="carte"><h3>Par quelle page les gens entrent</h3><div id="entrees"></div></div>
      <div class="carte"><h3>Les campagnes de tes liens</h3><div id="campagnes"></div></div>
    </div>
  </section>

  <section>
    <h2>📜 Jusqu'où les gens lisent</h2>
    <p class="sous">Chaque barre montre combien de lectures sont allées jusqu'à ce bloc, du haut vers le bas de la page.</p>
    <div class="carte"><div class="outil"><label for="page">Page</label><select id="page"></select></div><div id="lecture"></div></div>
  </section>

  <section>
    <h2>👆 Sur quoi ils cliquent</h2>
    <p class="sous">Un bouton est « vu » quand il apparaît à l'écran. S'il est peu vu, c'est sa place qui est en cause. S'il est vu mais peu cliqué, c'est plutôt son texte ou sa promesse.</p>
    <div class="carte cadre" id="boutons"></div>
  </section>

  <section>
    <h2>📝 Où ils abandonnent</h2>
    <p class="sous">Combien de personnes atteignent chaque étape. Ce qu'elles écrivent ou cochent n'est jamais lu.</p>
    <div class="carte"><div class="outil"><label for="form">Formulaire</label><select id="form"></select></div><div id="etapes"></div></div>
  </section>

  <section>
    <h2>✉️ Ta liste et tes mails</h2>
    <p class="sous">Lu dans Brevo, en totaux seulement. Ces chiffres couvrent toutes les inscriptions, y compris par tes formulaires Tally.</p>
    <div class="deux" id="brevo"><p class="vide">Chargement…</p></div>
  </section>

  <details>
    <summary>Comment lire ces chiffres</summary>
    <ul>
      <li>Une arrivée est une visite qui vient de l'extérieur du site. Une même personne qui revient trois fois compte trois arrivées : rien ne permet de la reconnaître, c'est voulu.</li>
      <li>La publicité, la newsletter et les campagnes ne sont visibles que pour les personnes qui ont cliqué sur « Accepter ». Pour les autres, on ne connaît que le site d'où elles viennent.</li>
      <li>Une publicité n'apparaît comme « Pub » que si le lien de l'annonce contient <code>utm_medium=pub</code>, par exemple <code>?utm_source=facebook&amp;utm_medium=pub&amp;utm_campaign=quiz-janv27</code>.</li>
      <li>« Clic pour réserver » n'est pas une réservation : la suite se passe dans ton agenda Google, que cette page ne voit pas. De même, les formulaires Tally ont leurs propres statistiques dans Tally.</li>
      <li>En dessous de 30 visites, la page n'affiche pas de conclusion : un ou deux visiteurs suffiraient à la renverser. Au-delà, ce sont des pistes à tester, pas des certitudes.</li>
      <li>Un bouton « peu vu » apparaît dans moins de 30 % des lectures de sa page. « Marche » veut dire au moins 5 clics pour 100 affichages, « peu cliqué » moins de 1. Ces repères sont les miens, ils se règlent.</li>
      <li>Les visites faites depuis un appareil connecté à cette page, et celles des robots reconnus, ne sont pas comptées.</li>
    </ul>
  </details>
  <div class="fin"><span id="depuis"></span><form method="post" action="/suivi/"><input type="hidden" name="action" value="sortir"><button>Me déconnecter de cet appareil</button></form></div>
</main>

<script>
(function () {
  var MIN = 30, D, jours = 30;
  var $ = function (id) { return document.getElementById(id); };
  var CANAUX = { '': 'Direct ou inconnu', google: 'Google', bing: 'Bing', linkedin: 'LinkedIn', facebook: 'Facebook', instagram: 'Instagram', youtube: 'YouTube', tiktok: 'TikTok', whatsapp: 'WhatsApp', newsletter: 'Newsletter', brevo: 'Newsletter', chatgpt: 'ChatGPT', pub: 'Pub', 'pub facebook': 'Pub Facebook', 'pub instagram': 'Pub Instagram', 'pub google': 'Pub Google' };
  function e(t) { return String(t).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function nb(n) { return Number(n).toLocaleString('fr-FR'); }
  function s(n, mot, pluriel) { return nb(n) + ' ' + (n > 1 ? (pluriel || mot + 's') : mot); }
  // Un pourcentage sur 6 visites tromperait : en dessous de MIN, on donne le compte.
  function part(n, sur) { return sur < MIN ? nb(n) + ' sur ' + nb(sur) : (n / sur < 0.01 && n ? 'moins de 1' : Math.round(n / sur * 100)) + ' %'; }
  function canal(c) { return CANAUX[c] || c; }
  function page(p) { return D.noms[p] || p; }
  function date(j) { return new Date(j + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' }).replace(/^1 /, '1er '); }
  function somme(l, f) { return l.reduce(function (t, x) { return t + (f ? f(x) : x); }, 0); }
  function vide(t) { return '<p class="vide">' + t + '</p>'; }
  function liste(o) { return Object.keys(o || {}); }

  var INSCRIPTIONS = ['Newsletter et live', 'Quiz', 'Drivers'];
  function obj(o, noms) { return somme(o.objectifs.filter(function (x) { return noms.indexOf(x.nom) >= 0; }), function (x) { return x.n; }); }

  function barres(lignes, max, chute, texteChute) {
    return '<div class="barres">' + lignes.map(function (l, i) {
      return (chute === i ? '<div class="chute">↓ ' + texteChute + '</div>' : '') +
        '<div' + (chute > 0 && i >= chute ? ' class="apres"' : '') + '><span class="l">' + e(l.nom) + '</span><span class="p"><i style="width:' + (max ? Math.min(100, l.n / max * 100) : 0) + '%"></i></span><span class="v">' + l.valeur + '</span></div>';
    }).join('') + '</div>';
  }

  // ---- Lecture des données ----
  function blocs(p) {
    var b = (D.pages[p] || {}).blocs || {};
    return liste(b).map(function (n) { return { nom: n, rang: b[n].rang, n: b[n].n }; }).sort(function (x, y) { return x.rang - y.rang; });
  }
  // Plus grosse perte entre deux lignes qui se suivent : renvoie le rang de la seconde.
  function chute(l) {
    var rang = -1, perte = 0;
    for (var i = 1; i < l.length; i++) if (l[i - 1].n - l[i].n > perte) { perte = l[i - 1].n - l[i].n; rang = i; }
    return { rang: rang, perte: perte };
  }
  function boutons() {
    var t = {};
    liste(D.pages).forEach(function (p) {
      var pg = D.pages[p];
      liste(pg.boutons).forEach(function (cle) {
        var b = pg.boutons[cle], c = cle.split('|'), commun = c[0] === 'Menu' || c[0] === 'Pied de page';
        var k = (commun ? '' : p) + '|' + cle, x = t[k] = t[k] || { commun: commun, page: commun ? 'Toutes les pages' : page(p), bloc: c[0], nom: c[1], vu: 0, clics: 0, lectures: 0, bouton: 0 };
        x.vu += b.vu || 0; x.clics += b.clics || 0; x.lectures += pg.vues || 0; x.vers = b.vers || x.vers || ''; x.bouton = Math.max(x.bouton, b.bouton || 0, b.vu ? 1 : 0);
      });
    });
    return liste(t).map(function (k) { var x = t[k]; x.vu = Math.max(x.vu, x.clics); x.etat = etat(x); return x; });
  }
  function etat(x) {
    if (x.lectures < MIN) return ['bof', '… Trop tôt'];
    if (x.vu / x.lectures < 0.3) return ['non', '○ Peu vu'];
    if (x.vu < MIN) return ['bof', '… Trop tôt'];
    if (x.clics / x.vu >= 0.05) return ['ok', '✓ Marche'];
    if (x.clics / x.vu < 0.01) return ['non', '△ Vu, peu cliqué'];
    return ['bof', '– Moyen'];
  }
  function etapes(nom) {
    var f = D.formulaires[nom] || {};
    return liste(f).map(Number).sort(function (a, b) { return a - b; }).map(function (i) { return { nom: f[i].nom, n: f[i].n }; });
  }
  function sources() {
    var t = {};
    function x(c) { var k = canal(c); return t[k] = t[k] || { nom: k, n: 0, accord: 0, inscrits: 0, reserve: 0 }; }
    D.sources.forEach(function (l) { var v = x(l.canal); v.n += l.n; if (l.accord) v.accord += l.n; });
    D.objectifs.forEach(function (o) { if (!o.accord) return; if (INSCRIPTIONS.indexOf(o.nom) >= 0) x(o.canal).inscrits += o.n; if (o.nom === 'Réserver') x(o.canal).reserve += o.n; });
    var reste = D.arrivees - somme(D.sources, function (l) { return l.n; });
    if (reste > 0) x('').n += reste;
    return liste(t).map(function (k) { return t[k]; }).sort(function (a, b) { return b.n - a.n; });
  }

  // ---- En un coup d'œil : trois listes de constats, tirées des chiffres ----
  function lecons() {
    var bien = [], bloque = [], essai = [];
    var src = sources().filter(function (x) { return x.nom !== CANAUX['']; })[0];
    if (src && D.arrivees >= MIN) bien.push('<b>' + e(src.nom) + '</b> est ton premier canal identifié : ' + part(src.n, D.arrivees) + ' des arrivées.');
    var b = boutons().filter(function (x) { return x.bouton; });
    // Les boutons de menu, de pied de page et ceux qui font avancer un test ne disent rien de l'attrait d'une page.
    b = b.filter(function (x) { return !x.commun; });
    var top = b.filter(function (x) { return x.etat[0] === 'ok' && x.vers; }).sort(function (x, y) { return y.clics - x.clics; })[0];
    if (top) bien.push('Le bouton <b>« ' + e(top.nom) + ' »</b> (' + e(top.page) + ') est cliqué ' + part(top.clics, top.vu) + ' des fois où il est vu.');
    var peu = b.filter(function (x) { return x.etat[1] === '○ Peu vu'; }).sort(function (x, y) { return y.lectures - x.lectures; })[0];
    if (peu) {
      bloque.push('Le bouton <b>« ' + e(peu.nom) + ' »</b> (' + e(peu.page) + ') n\'apparaît que dans ' + part(peu.vu, peu.lectures) + ' des lectures.');
      essai.push('Remonter le bouton <b>« ' + e(peu.nom) + ' »</b> plus haut dans la page « ' + e(peu.page) + ' ».');
    }
    var fade = b.filter(function (x) { return x.etat[1] === '△ Vu, peu cliqué'; }).sort(function (x, y) { return y.vu - x.vu; })[0];
    if (fade) essai.push('Reformuler le bouton <b>« ' + e(fade.nom) + ' »</b> (' + e(fade.page) + ') : ' + s(fade.vu, 'affichage') + ', ' + s(fade.clics, 'clic') + '.');
    var p = liste(D.pages).filter(function (x) { return x !== '/mentions-legales/' && (D.pages[x].vues || 0) >= MIN && blocs(x).length > 2; }).sort(function (x, y) { return D.pages[y].vues - D.pages[x].vues; })[0];
    if (p) {
      var l = blocs(p), c = chute(l);
      if (c.perte > 0) {
        bloque.push('Sur « ' + e(page(p)) + ' », la plus grosse perte se fait après <b>« ' + e(l[c.rang - 1].nom) + ' »</b> : ' + s(c.perte, 'lecture s\'arrête', 'lectures s\'arrêtent') + ' là.');
        essai.push(c.rang === 1 ? 'Donner envie de descendre dès le haut de « ' + e(page(p)) + ' », en annonçant ce qui vient ensuite.' : 'Raccourcir <b>« ' + e(l[c.rang - 1].nom) + ' »</b>, ou annoncer juste avant ce qui suit.');
      }
    }
    var pire = null;
    liste(D.formulaires).forEach(function (n) {
      var l = etapes(n), c = chute(l);
      if (l.length && l[0].n >= MIN && c.rang > 0 && l[c.rang - 1].n >= MIN && (!pire || c.perte / l[c.rang - 1].n > pire.taux)) pire = { form: n, bloc: l[c.rang - 1].nom, taux: c.perte / l[c.rang - 1].n, perte: c.perte, avant: l[c.rang - 1].n };
    });
    if (pire) {
      var jamais = pire.bloc === 'Voit le formulaire';
      bloque.push(jamais ? part(pire.perte, pire.avant) + ' des personnes voient le formulaire <b>« ' + e(pire.form) + ' »</b> sans le commencer.' : 'Dans « ' + e(pire.form) + ' », ' + part(pire.perte, pire.avant) + ' des personnes s\'arrêtent à <b>« ' + e(pire.bloc) + ' »</b>.');
      essai.push(jamais ? 'Dire plus clairement, juste au-dessus du formulaire, ce que la personne reçoit et quand.' : 'Simplifier ou reformuler cette étape de « ' + e(pire.form) + ' », puis comparer sur la période suivante.');
    }
    var tot = 'Pas encore assez de visites pour le dire.';
    $('lecons').innerHTML = [['✓', 'Ce qui marche', bien, 'ok'], ['△', 'Ce qui bloque', bloque, 'non'], ['→', 'À essayer', essai, '']].map(function (x) {
      return '<div class="carte"><h3><span class="' + x[3] + '" aria-hidden="true">' + x[0] + '</span>' + x[1] + '</h3>' + (x[2].length ? '<ul>' + x[2].map(function (t) { return '<li>' + t + '</li>'; }).join('') + '</ul>' : vide(tot)) + '</div>';
    }).join('');
    $('etat').textContent = D.arrivees === 0 ? 'Aucune arrivée comptée sur cette période pour le moment.' :
      D.arrivees < MIN ? s(D.arrivees, 'arrivée') + ' sur la période. Les constats apparaissent à partir de ' + MIN + ' visites, pour rester fiables.' : 'Les constats sont tirés de tes chiffres. Ce sont des pistes à tester, une à la fois.';
  }

  function tuiles() {
    var a = D.avant;
    function d(n, av) {
      if (!a) return 'pas encore de période à comparer';
      var x = n - av;
      return x === 0 ? 'comme la période d\'avant' : (x > 0 ? '▲ ' : '▼ ') + nb(Math.abs(x)) + ' par rapport à avant (' + nb(av) + ')';
    }
    var insc = obj(D, INSCRIPTIONS), res = obj(D, ['Réserver']);
    $('tuiles').innerHTML = [
      ['Arrivées sur le site', D.arrivees, d(D.arrivees, a && a.arrivees)],
      ['Inscriptions', insc, d(insc, a && obj(a, INSCRIPTIONS)), INSCRIPTIONS.map(function (n) { return n + ' ' + nb(obj(D, [n])); }).join(' · ')],
      ['Clics pour réserver', res, d(res, a && obj(a, ['Réserver']))],
      ['Visites sur mobile', D.arrivees ? part(D.mobile, D.arrivees) : '0', 'le reste vient d\'un ordinateur']
    ].map(function (t) { return '<div class="carte"><span class="t">' + t[0] + '</span><span class="n">' + (typeof t[1] === 'number' ? nb(t[1]) : t[1]) + '</span><span class="d">' + e(t[2]) + (t[3] ? '<br>' + e(t[3]) : '') + '</span></div>'; }).join('');
  }

  function chemin() {
    var v = function (l) { return somme(l, function (p) { return (D.pages[p] || {}).vues || 0; }); };
    var offre = v(['/accompagnement/', '/porte-sens/', '/porte-tournant/', '/porte-visibilite/']), seance = v(['/seance-decouverte/']);
    $('chemin').innerHTML = [['Arrivées', D.arrivees, 'sur le site'], ['Pages d\'offre', offre, 'accompagnement et portes d\'entrée'], ['Séance Découverte', seance, 'page affichée'], ['Clic pour réserver', obj(D, ['Réserver']), 'vers ton agenda']].map(function (x, i) {
      return '<div>' + x[0] + '<b>' + nb(x[1]) + '</b><small>' + x[2] + (i && D.arrivees >= MIN ? '<br>' + nb(Math.round(x[1] / D.arrivees * 1000) / 10) + ' pour 100 arrivées' : '') + '</small></div>';
    }).join('');
  }

  function arrivees() {
    var serie = D.serie, max = Math.max.apply(null, serie.map(function (x) { return x.n; }));
    // Sur 3 mois et 1 an, une colonne par semaine : plus lisible.
    if (serie.length > 45) {
      var sem = [];
      for (var i = serie.length; i > 0; i -= 7) { var g = serie.slice(Math.max(0, i - 7), i); sem.unshift({ j: g[0].j, n: somme(g, function (x) { return x.n; }), sem: 1 }); }
      serie = sem; max = Math.max.apply(null, serie.map(function (x) { return x.n; }));
    }
    var lib = function (x) { return (x.sem ? 'Semaine du ' : '') + date(x.j) + ' : ' + s(x.n, 'arrivée'); };
    var defaut = max ? (serie[0].sem ? 'Meilleure semaine : celle du ' : 'Meilleur jour : le ') + date(serie.filter(function (x) { return x.n === max; })[0].j) + ', ' + s(max, 'arrivée') : 'Aucune arrivée comptée pour le moment.';
    $('jours').innerHTML = serie.map(function (x) { return '<div tabindex="0" aria-label="' + e(lib(x)) + '"><i style="height:' + (max ? x.n / max * 100 : 0) + '%"></i></div>'; }).join('');
    $('axe').innerHTML = '<span>' + date(serie[0].j) + '</span><span>' + date(D.serie[D.serie.length - 1].j) + '</span>';
    $('lejour').textContent = defaut;
    [].forEach.call($('jours').children, function (el, i) {
      el.onmouseenter = el.onfocus = function () { $('lejour').textContent = lib(serie[i]); };
      el.onmouseleave = el.onblur = function () { $('lejour').textContent = defaut; };
    });

    var acc = somme(D.sources.filter(function (x) { return x.accord; }), function (x) { return x.n; });
    $('source-sous').textContent = D.arrivees ? s(acc, 'arrivée') + ' sur ' + nb(D.arrivees) + ' avec les cookies acceptés. La pub et la newsletter ne sont visibles que pour celles-là.' : 'Les canaux apparaîtront dès les premières visites.';
    var l = sources(), m = l.length ? l[0].n : 0;
    $('sources').innerHTML = l.length ? '<table><thead><tr><th>Canal</th><th style="width:34%"></th><th class="num">Arrivées</th><th class="num">Avec accord</th><th class="num">Inscriptions</th><th class="num">Clics réserver</th></tr></thead><tbody>' + l.map(function (x) {
      return '<tr><td>' + e(x.nom) + '</td><td><div class="barres"><span class="p" style="display:block;margin:3px 0"><i style="width:' + x.n / m * 100 + '%"></i></span></div></td><td class="num">' + nb(x.n) + '</td><td class="num">' + nb(x.accord) + '</td><td class="num">' + nb(x.inscrits) + '</td><td class="num">' + nb(x.reserve) + '</td></tr>';
    }).join('') + '</tbody></table><p class="note">Inscriptions et clics sont rattachés à un canal seulement quand les cookies sont acceptés : compare-les à la colonne « Avec accord ».</p>' : vide('Rien à afficher pour le moment.');

    var en = liste(D.entrees).map(function (p) { return { nom: page(p), n: D.entrees[p], valeur: nb(D.entrees[p]) }; }).sort(function (a, b) { return b.n - a.n; }).slice(0, 7);
    $('entrees').innerHTML = en.length ? barres(en, en[0].n) : vide('Rien à afficher pour le moment.');
    var ca = {};
    D.sources.forEach(function (x) { if (x.campagne) { var k = x.campagne + ' · ' + canal(x.canal); ca[k] = (ca[k] || 0) + x.n; } });
    ca = liste(ca).map(function (k) { return { nom: k, n: ca[k], valeur: nb(ca[k]) }; }).sort(function (a, b) { return b.n - a.n; }).slice(0, 7);
    $('campagnes').innerHTML = ca.length ? barres(ca, ca[0].n) : vide('Aucun lien avec marqueur de campagne sur la période.');
  }

  function lecture() {
    var l = blocs($('page').value), max = l.length ? Math.max.apply(null, l.map(function (x) { return x.n; })) : 0, c = chute(l);
    if (!max) { $('lecture').innerHTML = vide('Aucune lecture comptée sur la période.'); return; }
    l.forEach(function (x) { x.valeur = part(x.n, max); });
    $('lecture').innerHTML = barres(l, max, max >= MIN ? c.rang : -1, 'Ici, ' + s(c.perte, 'lecture s\'arrête', 'lectures s\'arrêtent') + ' : c\'est le plus gros décrochage de la page') +
      (max < MIN ? '<p class="note">' + s(max, 'lecture') + ' : encore trop peu pour désigner un point de décrochage.</p>' : '');
  }

  function clics() {
    var tous = boutons(), b = tous.filter(function (x) { return x.bouton; }).sort(function (x, y) { return y.clics - x.clics || y.vu - x.vu; });
    var liens = tous.filter(function (x) { return !x.bouton; }).sort(function (x, y) { return y.clics - x.clics; }).slice(0, 7);
    function ligne(x) { return '<tr><td><b>' + e(x.nom) + '</b><small>' + e(x.page) + ' · ' + e(x.bloc) + '</small></td><td class="num">' + part(x.vu, x.lectures) + '</td><td class="num">' + nb(x.clics) + '</td><td class="num">' + part(x.clics, x.vu) + '</td><td class="etat ' + x.etat[0] + '">' + x.etat[1] + '</td></tr>'; }
    var tete = '<table><thead><tr><th>Bouton</th><th class="num">Vu dans</th><th class="num">Clics</th><th class="num">Cliqué quand vu</th><th>Constat</th></tr></thead><tbody>';
    $('boutons').innerHTML = !b.length ? vide('Aucun bouton vu sur la période.') : tete + b.slice(0, 10).map(ligne).join('') + '</tbody></table>' +
      (b.length > 10 ? '<details><summary>Voir les ' + (b.length - 10) + ' autres boutons</summary>' + tete + b.slice(10).map(ligne).join('') + '</tbody></table></details>' : '') +
      (liens.length ? '<details><summary>Les liens les plus cliqués, hors boutons</summary><div style="margin-top:14px">' + barres(liens.map(function (x) { return { nom: x.nom + ' (' + x.page + ')', n: x.clics, valeur: nb(x.clics) }; }), liens[0].clics) + '</div></details>' : '');
  }

  function formulaire() {
    var l = etapes($('form').value), c = chute(l);
    if (!l.length) { $('etapes').innerHTML = vide('Aucun formulaire vu sur la période.'); return; }
    var max = l[0].n;
    l.forEach(function (x) { x.valeur = part(x.n, max); });
    $('etapes').innerHTML = barres(l, max, max >= MIN ? c.rang : -1, 'Ici, ' + s(c.perte, 'personne abandonne', 'personnes abandonnent') + ' : c\'est l\'étape qui fait le plus fuir') +
      (max < MIN ? '<p class="note">' + s(max, 'personne') + ' : encore trop peu pour désigner une étape.</p>' : '');
  }

  function choix(sel, options) {
    var garde = sel.value;
    sel.innerHTML = options.map(function (o) { return '<option value="' + e(o[0]) + '">' + e(o[1]) + '</option>'; }).join('') || '<option value="">Rien pour le moment</option>';
    if (options.some(function (o) { return o[0] === garde; })) sel.value = garde;
  }

  function brevo(b) {
    if (b.erreur) { $('brevo').innerHTML = vide('Brevo n\'a pas répondu. Recharge la page dans un instant.'); return; }
    var c = liste(b.canaux).map(function (k) { return { nom: k.charAt(0).toUpperCase() + k.slice(1), n: b.canaux[k], valeur: nb(b.canaux[k]) }; });
    $('brevo').innerHTML = '<div class="carte"><h3>' + s(b.nouveaux, 'nouveau contact', 'nouveaux contacts') + '</h3>' + (c.length ? barres(c, c[0].n) + '<p class="note">Le canal est enregistré depuis le 16 décembre 2026. Les contacts plus anciens sont « non renseignés ».</p>' : vide('Aucun nouveau contact sur la période.')) + '</div>' +
      '<div class="carte cadre"><h3>Tes 4 derniers envois</h3>' + (b.mails.length ? '<table><thead><tr><th>Mail</th><th class="num">Reçus</th><th class="num">Ouverts</th><th class="num">Clics</th></tr></thead><tbody>' + b.mails.map(function (m) { return '<tr><td>' + e(m.nom) + '<small>' + (m.le ? date(m.le) : '') + (m.departs ? ' · ' + s(m.departs, 'désinscription') : '') + '</small></td><td class="num">' + nb(m.recus) + '</td><td class="num">' + nb(m.ouverts) + '</td><td class="num">' + nb(m.clics) + '</td></tr>'; }).join('') + '</tbody></table><p class="note">Les ouvertures sont surestimées : certaines messageries ouvrent les mails toutes seules. Les clics sont plus sûrs.</p>' : vide('Aucun envoi trouvé.')) + '</div>';
  }

  function lis(quoi) {
    return fetch('/suivi/?' + quoi + '=1&jours=' + jours, { cache: 'no-store' }).then(function (r) { if (r.status === 401) location.reload(); if (!r.ok) throw new Error(r.status); return r.json(); });
  }
  function charge() {
    var demande = jours;
    document.querySelector('main').classList.add('attend');
    document.querySelectorAll('.choix button').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.dataset.j === jours)); });
    lis('donnees').then(function (d) {
      if (demande !== jours) return;
      D = d;
      $('exemple').hidden = !D.exemple;
      $('periode').textContent = 'Du ' + date(D.serie[0].j) + ' au ' + date(D.serie[D.serie.length - 1].j) + ', aujourd\'hui compris';
      $('depuis').textContent = D.debut ? 'Comptage commencé le ' + date(D.debut) + ' ' + D.debut.slice(0, 4) + '.' : 'Le comptage commence avec la première visite.';
      choix($('page'), liste(D.pages).filter(function (p) { return D.pages[p].vues; }).sort(function (x, y) { return D.pages[y].vues - D.pages[x].vues; }).map(function (p) { return [p, page(p) + ' (' + s(D.pages[p].vues, 'lecture') + ')']; }));
      choix($('form'), liste(D.formulaires).map(function (f) { return [f, f]; }));
      lecons(); tuiles(); chemin(); arrivees(); lecture(); clics(); formulaire();
      document.querySelector('main').classList.remove('attend');
    }).catch(function () { $('periode').textContent = 'Les chiffres n\'ont pas pu être lus. Recharge la page dans un instant.'; });
    lis('brevo').then(function (b) { if (demande === jours) brevo(b); }).catch(function () { brevo({ erreur: true }); });
  }
  document.querySelector('.choix').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (b) { jours = +b.dataset.j; charge(); } });
  $('page').addEventListener('change', lecture);
  $('form').addEventListener('change', formulaire);
  charge();
})();
</script>
</body>
</html>
