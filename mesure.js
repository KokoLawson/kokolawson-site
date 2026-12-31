// ============================================
// Mesure d'audience maison, lue par Koko sur /suivi/. Chargée par cookie-consent.js.
//
// Règle suivie (critères CNIL de la mesure exemptée de consentement) : aucun cookie, aucun
// identifiant, aucune adresse IP, aucun contenu saisi. Seuls des compteurs par jour partent
// vers /api/mesure. Les marqueurs de campagne (utm) ne sont lus qu'après « Accepter » ;
// sinon, seul le site d'où vient la visite est compté.
// Opposition : bouton de /mentions-legales/#cookies, retenu dans « mesure_refusee ».
// ============================================
(function () {
  var lu = function (cle) { try { return localStorage.getItem(cle); } catch (e) { return null; } };
  if (navigator.webdriver || lu('mesure_refusee') || !window.IntersectionObserver || !navigator.sendBeacon) return;

  var arrivee = window.canalArrivee || { canal: '', campagne: '', site: '', interne: false };
  var page = location.pathname.replace(/index\.html$/, ''), lot = [], deja = {}, partie = false, estArrivee = false;

  function texte(el, max) { return el ? el.textContent.replace(/\s+/g, ' ').trim().slice(0, max) : ''; }
  function note(evenement, uneFois) {
    var cle = evenement.join('|');
    if (uneFois && deja[cle]) return;
    deja[cle] = true;
    lot.push(evenement);
  }
  function accord() { return lu('cookie_consent') === 'accepted'; }
  function envoie() {
    if (!partie) return;
    // La provenance attend le départ de la page : le choix sur les cookies est alors connu.
    if (estArrivee) {
      estArrivee = false;
      note(accord() ? ['s', arrivee.canal, arrivee.campagne, 1] : ['s', arrivee.site, '', 0]);
    }
    while (lot.length) {
      navigator.sendBeacon('/api/mesure', new Blob([JSON.stringify({ p: page, e: lot.splice(0, 40) })], { type: 'application/json' }));
    }
  }

  // ---- Blocs : jusqu'où la page est lue ----
  var blocs = [];
  function nomBloc(el) {
    if (el.dataset.bloc) return el.dataset.bloc;
    if (el.matches('nav')) return 'Menu';
    if (el.matches('footer')) return 'Pied de page';
    if (el.matches('h2')) return texte(el, 70);
    if (el.matches('.hero, .minihero')) return 'Haut de page';
    return texte(el.querySelector('h2') || el.querySelector('.kicker, h3'), 70) || 'Sans titre';
  }
  function blocDe(el) {
    var parent = el.closest('section, header, .cta-band, nav, footer.site');
    if (parent) return nomBloc(parent);
    var titre = '';
    blocs.forEach(function (b) { if (b.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING) titre = nomBloc(b); });
    return titre;
  }
  function guette(marge, action) {
    return new IntersectionObserver(function (vus, o) {
      vus.forEach(function (v) { if (v.isIntersecting) { o.unobserve(v.target); action(v.target); } });
    }, { rootMargin: marge });
  }

  // ---- Boutons : vus, puis cliqués ----
  var boutonVu = guette('0px 0px -5% 0px', function (el) { note(['w', blocDe(el), texte(el, 60)], true); });
  function chercheBoutons() {
    document.querySelectorAll('.btn, button[type=submit]').forEach(function (el) {
      if (el.dataset.guette || el.closest('#cookie-banner')) return;
      el.dataset.guette = '1';
      boutonVu.observe(el);
    });
  }
  function clic(e) {
    var el = e.target.closest && e.target.closest('a[href], .btn, button[type=submit]');
    if (!el || el.closest('#cookie-banner')) return;
    var bouton = el.matches('.btn, button'), vers = '';
    if (el.href) vers = el.origin === location.origin ? el.pathname : (el.hostname || el.protocol.replace(':', ''));
    note(['c', blocDe(el), texte(el, 60) || 'Image', vers, bouton ? 1 : 0]);
    if (/calendar\.app\.google/.test(vers)) objectif('Réserver');
    if (/buy\.stripe\.com/.test(vers)) objectif('Payer l\'atelier');
  }

  // ---- Formulaires : chaque étape atteinte, jamais ce qui est écrit ----
  // Atteindre une étape suppose d'avoir passé les précédentes.
  function court(t) { return t.length > 90 ? t.slice(0, 88).trim() + '…' : t; }
  function etape(nom, libelles, n) {
    for (var i = 1; i <= n; i++) note(['q', nom, i, court(String(libelles[i - 1]))], true);
    setTimeout(chercheBoutons, 0);
  }
  function objectif(nom) { note(['o', nom, accord() ? arrivee.canal : '', accord() ? 1 : 0], true); }
  function recoit(m) { if (m[0] === 'objectif') objectif(m[1]); else etape(m[0], m[1], m[2]); }

  function formulaireBrevo() {
    var f = document.getElementById('sib-form');
    if (!f) return;
    var nom = 'Newsletter et live', E = ['Voit le formulaire', 'Remplit son prénom', 'Remplit son adresse mail', 'Clique sur « Je m\'inscris »', 'Inscription confirmée'];
    guette('0px 0px -10% 0px', function () { etape(nom, E, 1); }).observe(f);
    f.addEventListener('change', function (e) {
      if (!e.target.value) return;
      if (e.target.id === 'PRENOM') etape(nom, E, 2);
      if (e.target.id === 'EMAIL') etape(nom, E, 3);
    });
    f.addEventListener('submit', function () {
      if (f.PRENOM && f.PRENOM.value && f.EMAIL && f.EMAIL.value) etape(nom, E, 4);
    }, true);
    document.addEventListener('inscription-brevo', function () { etape(nom, E, 5); objectif('Newsletter et live'); });
  }

  function demarre() {
    if (partie) return;
    partie = true;
    var nav = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {};
    note(['v']);
    estArrivee = !arrivee.interne && nav.type !== 'reload' && nav.type !== 'back_forward' &&
      document.referrer.indexOf(location.origin + '/') !== 0;
    if (estArrivee) note(['n']);
    var provenance = estArrivee;
    estArrivee = false; envoie(); estArrivee = provenance;

    blocs = [].slice.call(document.querySelectorAll('section, header.hero, header.minihero, .cta-band, article.article h2, footer.site'));
    var rang = function (el) { note(['b', blocs.indexOf(el) + 1, nomBloc(el)], true); };
    var blocVu = guette('0px 0px -25% 0px', rang), basVu = guette('0px', rang);
    blocs.forEach(function (el) { (el.matches('footer') ? basVu : blocVu).observe(el); });

    chercheBoutons();
    formulaireBrevo();
    document.addEventListener('click', clic, true);
    document.addEventListener('auxclick', function (e) { if (e.button === 1) clic(e); }, true);
    var attente = window.mesureFile || [];
    window.mesureFile = { push: recoit };
    attente.forEach(recoit);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') envoie(); });
    window.addEventListener('pagehide', envoie);
  }

  // Une page préchargée ou ouverte en arrière-plan ne compte que si elle est regardée.
  if (document.visibilityState === 'visible') demarre();
  else document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') demarre(); });
})();
