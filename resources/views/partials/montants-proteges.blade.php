{{-- Un montant ne change que si on l'écrit : ni petites flèches, ni molette, ni touches haut/bas. --}}
<style>
input[type=number]{-moz-appearance:textfield;appearance:textfield}
input[type=number]::-webkit-inner-spin-button,input[type=number]::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
</style>
<script>
(function () {
    const estNombre = e => e.target instanceof HTMLInputElement && e.target.type === 'number';
    document.addEventListener('keydown', e => {
        if (estNombre(e) && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) e.preventDefault();
    }, true);
    // On quitte la case au lieu de bloquer la molette : la page continue de défiler.
    document.addEventListener('wheel', e => {
        if (estNombre(e) && document.activeElement === e.target) e.target.blur();
    }, { capture: true, passive: true });
})();
</script>
