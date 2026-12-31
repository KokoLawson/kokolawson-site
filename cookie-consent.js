// ============================================
// Cookie consent + Google Analytics — kokolawson.com
// Fichier unique partagé par toutes les pages du site.
// Pour modifier le texte, les couleurs ou l'ID GA : éditer ce fichier uniquement.
// ============================================

(function () {
  var GA_ID = 'G-6LL5YFC43R';

  // ---- Canal d'arrivee -------------------------------------------
  // D'ou vient la visite : marqueurs du lien (utm_source, utm_campaign, utm_content), sinon site
  // d'origine. Rien n'est stocke sur l'appareil : le canal suit de page en page par le lien
  // clique (parametres via et viac, retires aussitot de l'adresse). Il n'est envoye qu'avec une
  // inscription : fonctions Netlify resultat-quiz, resultat-drivers et canal-arrivee.
  var SITES = [['youtube', /(^|\.)(youtube\.com|youtu\.be)$|youtube/], ['linkedin', /(^|\.)(linkedin\.com|lnkd\.in)$|linkedin/],
    ['instagram', /instagram/], ['tiktok', /tiktok/], ['facebook', /facebook/], ['whatsapp', /whatsapp|^wa\.me$/],
    ['google', /(^|\.)google\.|googlequicksearchbox/], ['bing', /(^|\.)bing\.com$/], ['chatgpt', /(^|\.)(chatgpt|openai)\.com$/]];

  var ALIAS = { fb: 'facebook', ig: 'instagram', yt: 'youtube' };

  function lireCanal() {
    var p = new URLSearchParams(location.search);
    var canal = p.get('utm_source') || p.get('via') || '';
    var campagne = [p.get('utm_campaign'), p.get('utm_content')].filter(Boolean).join(' / ') || p.get('viac') || '';
    // Publicite payante : utm_medium=pub (ou cpc, ads, paid...) dans le lien de l'annonce, ou clic Google Ads.
    if (/^(pub|cpc|ppc|ads?|paid.*)$/i.test(p.get('utm_medium') || '')) canal = 'pub ' + (ALIAS[canal.toLowerCase()] || canal);
    else if (!canal && p.has('gclid')) canal = 'pub google';
    var site = '', interne = p.has('via');
    if (document.referrer) {
      var hote = document.referrer.replace(/^[a-z-]+:\/\//, '').split(/[\/:?]/)[0].toLowerCase();
      if (hote && hote.replace(/^www\./, '') !== location.hostname.replace(/^www\./, '')) {
        site = hote.replace(/^www\./, '');
        for (var i = 0; i < SITES.length; i++) if (SITES[i][1].test(hote)) { site = SITES[i][0]; break; }
      }
    }
    canal = canal || site;
    if (p.has('via') || p.has('viac')) {
      p.delete('via'); p.delete('viac');
      history.replaceState(history.state, '', location.pathname + (p.toString() ? '?' + p : '') + location.hash);
    }
    return { canal: canal, campagne: campagne, site: site, interne: interne };
  }

  function transmettreCanal(e) {
    var a = e.target && e.target.closest && e.target.closest('a[href]');
    if (!a || !window.canalArrivee.canal || a.origin !== location.origin || a.pathname === location.pathname) return;
    var u = new URL(a.href);
    u.searchParams.set('via', window.canalArrivee.canal);
    if (window.canalArrivee.campagne) u.searchParams.set('viac', window.canalArrivee.campagne);
    a.href = u.href;
  }

  window.canalArrivee = { canal: '', campagne: '', site: '', interne: false };
  try {
    window.canalArrivee = lireCanal();
    document.addEventListener('click', transmettreCanal, true);
    document.addEventListener('auxclick', transmettreCanal, true);
  } catch (err) { /* navigateur ancien : le canal reste inconnu */ }

  // Injecte le HTML du bandeau
  function injecterBandeau() {
    var div = document.createElement('div');
    div.id = 'cookie-banner';
    div.style.cssText = 'display:none; position:fixed; bottom:0; left:0; right:0; z-index:9999; background:#002060; border-top:2px solid #c6a016; padding:20px 5%; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap;';
    div.innerHTML =
      '<p style="font-size:14px; color:rgba(255,255,255,0.85); line-height:1.6; margin:0; max-width:700px; font-family:\'Hanken Grotesk\',system-ui,sans-serif;">' +
        'Avec ton accord, ce site utilise Google Analytics et compte les canaux d\'arrivée (newsletter, réseau, publicité). Dans tous les cas, il tient des compteurs anonymes, sans cookie. ' +
        '<a href="/mentions-legales/#cookies" style="color:#c6a016; text-decoration:underline;">En savoir plus</a>' +
      '</p>' +
      '<div style="display:flex; gap:12px; flex-shrink:0;">' +
        '<button id="cookie-refuser" style="background:transparent; border:1px solid rgba(255,255,255,0.3); color:rgba(255,255,255,0.7); padding:10px 20px; font-size:13px; cursor:pointer; font-family:\'Hanken Grotesk\',system-ui,sans-serif;">Refuser</button>' +
        '<button id="cookie-accepter" style="background:#c6a016; border:none; color:#002060; padding:10px 24px; font-size:13px; font-weight:700; cursor:pointer; font-family:\'Hanken Grotesk\',system-ui,sans-serif;">Accepter</button>' +
      '</div>';
    document.body.appendChild(div);

    document.getElementById('cookie-accepter').addEventListener('click', accepterCookies);
    document.getElementById('cookie-refuser').addEventListener('click', refuserCookies);
  }

  function accepterCookies() {
    localStorage.setItem('cookie_consent', 'accepted');
    document.getElementById('cookie-banner').style.display = 'none';
    chargerGA();
  }

  function refuserCookies() {
    localStorage.setItem('cookie_consent', 'refused');
    document.getElementById('cookie-banner').style.display = 'none';
  }

  function chargerGA() {
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA_ID;
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    window.gtag = gtag;
    gtag('js', new Date());
    gtag('config', GA_ID);
  }


  // ---- Mesure : evenements envoyes a GA4 -------------------------
  // Les ecouteurs sont poses dans tous les cas, mais ils ne remontent
  // rien tant que gtag n'existe pas. Donc rien n'est mesure avant
  // acceptation des cookies : les chiffres sous-estiment la realite.
  function poserEvenements() {

    document.addEventListener('click', function (e) {
      if (!window.gtag || !e.target || !e.target.closest) return;
      var a = e.target.closest('a');
      if (!a) return;
      var href = a.getAttribute('href') || '';

      // La reservation part sur calendar.app.google : sans cet evenement,
      // la seule conversion du site est invisible dans GA.
      if (href.indexOf('calendar.app.google') > -1) {
        gtag('event', 'clic_reservation', { page: location.pathname });

      } else if (href.indexOf('youtube.com') > -1) {
        gtag('event', 'clic_youtube', {
          page: location.pathname,
          cible: href.indexOf('/watch') > -1 ? 'episode' : 'chaine'
        });
      }
    });

    // Inscription : on attend l'apparition du panneau de succes de Brevo.
    // Ecouter la soumission compterait aussi les envois rejetes.
    var succes = document.getElementById('success-message');
    // L'adresse est retenue pendant la saisie : Brevo peut vider le formulaire apres l'envoi.
    var champ = document.getElementById('EMAIL'), formulaire = document.getElementById('sib-form'), adresse = '';
    function retenir() { if (champ && champ.value) adresse = champ.value.trim(); }
    if (champ) { champ.addEventListener('input', retenir); champ.addEventListener('change', retenir); }
    if (formulaire) formulaire.addEventListener('submit', retenir, true);
    if (succes && window.MutationObserver) {
      new MutationObserver(function () {
        if (succes.getAttribute('data-compte')) return;
        if (getComputedStyle(succes).display === 'none') return;
        succes.setAttribute('data-compte', '1');
        retenir();
        if (adresse && window.fetch) {
          fetch('/api/canal-arrivee', {
            method: 'POST', keepalive: true,
            headers: { 'content-type': 'application/json' },
            body: JSON.stringify({ email: adresse, canal: window.canalArrivee.canal, campagne: window.canalArrivee.campagne })
          }).catch(function () {});
        }
        document.dispatchEvent(new Event('inscription-brevo'));
        if (window.gtag) {
          gtag('event', 'inscription_newsletter', { page: location.pathname });
        }
      }).observe(succes, { attributes: true, attributeFilter: ['style', 'class'] });
    }
  }

  // Page de suivi de Koko (/suivi/) : compteurs anonymes, voir l'en-tete de mesure.js.
  function chargerMesure() {
    var s = document.createElement('script');
    s.async = true;
    s.src = '/mesure.js';
    document.head.appendChild(s);
  }

  function init() {
    injecterBandeau();
    poserEvenements();
    chargerMesure();
    var consent = localStorage.getItem('cookie_consent');
    if (consent === 'accepted') {
      chargerGA();
    } else if (consent === 'refused') {
      // Ne rien faire
    } else {
      document.getElementById('cookie-banner').style.display = 'flex';
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
