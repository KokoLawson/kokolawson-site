<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Mon suivi · accès privé</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;1,9..144,500&family=Hanken+Grotesk:wght@400;500;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/style.css">
<style>.entree{max-width:560px;margin:12vh auto;padding:0 24px}.entree form{margin-top:26px}.info{margin-top:22px;padding:14px 18px;background:var(--cream);border-radius:6px}</style>
</head>
<body>
<main class="entree">
  <span class="kicker">Accès privé</span>
  <h1 style="font-size:34px;color:var(--navy);line-height:1.2;margin-bottom:14px">Mon suivi</h1>
<?php if (isset($v['cle'])): ?>
  <p class="lead">Ton lien est reconnu. Cet appareil restera connecté <?= SESSION_JOURS ?> jours.</p>
  <form method="post" action="/suivi/"><input type="hidden" name="action" value="entrer"><input type="hidden" name="cle" value="<?= echappe($v['cle']) ?>"><button class="btn">Entrer dans mon suivi</button></form>
<?php else: ?>
  <p class="lead">Pas de mot de passe : tu reçois un lien sur contact@kokolawson.com, tu cliques, c'est ouvert.</p>
  <form method="post" action="/suivi/"><input type="hidden" name="action" value="lien"><button class="btn">Recevoir mon lien par mail</button></form>
<?php endif; if (isset($v['message'])): ?>
  <p class="info" role="status"><?= echappe($v['message']) ?></p>
<?php endif; ?>
</main>
</body>
</html>
