{{-- Recharge la page toute seule après une mise à jour, sans jamais interrompre une saisie. --}}
<script>
(function () {
    const version = @json(\App\Support\VersionApp::actuelle()), adresse = @json(route('version', [], false));
    const CLE = 'ateliko-version-rechargee';
    let nouvelle = null, saisie = false, dernierGeste = Date.now(), derniereVerif = 0;

    ['input', 'change'].forEach(e => document.addEventListener(e, () => { saisie = true; }, true));
    ['pointerdown', 'keydown', 'scroll', 'touchmove'].forEach(e => document.addEventListener(e, () => { dernierGeste = Date.now(); }, { capture: true, passive: true }));

    const lire = () => { try { return sessionStorage.getItem(CLE); } catch (e) { return null; } };

    function occupe() {
        return saisie
            || Date.now() - dernierGeste < 5000
            || document.querySelector('.modal.show:not(#modalInstallApp), .swal2-container, .offcanvas.show')
            || document.activeElement?.matches('input, textarea, select')
            || window.jQuery?.active > 0
            || window.speechSynthesis?.speaking;
    }

    async function verifier() {
        if (document.hidden || nouvelle || Date.now() - derniereVerif < 10000) return;
        derniereVerif = Date.now();
        try {
            const r = await fetch(adresse, { cache: 'no-store', credentials: 'omit' });
            if (!r.ok) return; // hors ligne ou maintenance en cours
            const v = (await r.json()).version;
            // Un seul rechargement par version : jamais de boucle.
            if (v && v !== version && lire() !== v) nouvelle = v;
        } catch (e) { /* pas de réseau : on réessaiera */ }
    }

    setInterval(verifier, 60000);
    document.addEventListener('visibilitychange', verifier);
    window.addEventListener('online', verifier);
    window.addEventListener('pageshow', e => { if (e.persisted) verifier(); });
    setInterval(() => {
        if (!nouvelle || document.hidden || occupe()) return;
        try { sessionStorage.setItem(CLE, nouvelle); } catch (e) { return; }
        location.reload();
    }, 1000);
})();
</script>
