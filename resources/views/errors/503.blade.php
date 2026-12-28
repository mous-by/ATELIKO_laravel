<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ATELIKO - Mise à jour</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0d6efd;color:#fff;font-family:system-ui,sans-serif;text-align:center;padding:20px;box-sizing:border-box}
.image{font-size:90px;animation:bouge 1.5s ease-in-out infinite alternate}
h1{font-size:28px;margin:16px 0 8px}p{font-size:20px;margin:0}
@keyframes bouge{from{transform:rotate(-12deg)}to{transform:rotate(12deg)}}
</style>
</head>
<body>
<main>
<div class="image">🧵</div>
<h1>Mise à jour en cours</h1>
<p>⏳ Attendez un peu.<br>La page va s'ouvrir toute seule.</p>
</main>
<script>
// Dès que le site répond, on revient à l'accueil (pas de rechargement : la page pouvait venir d'un formulaire).
setInterval(async () => {
    try {
        const r = await fetch('/version', { cache: 'no-store', credentials: 'omit' });
        if (r.ok) location.replace('/');
    } catch (e) { /* on réessaie */ }
}, 5000);
</script>
</body>
</html>
