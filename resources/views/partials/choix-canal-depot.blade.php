{{-- Choix du canal de paiement de l'abonnement : numéro et code QR visibles sans rien ouvrir. $prefixe : unique dans la page. --}}
@php $canauxDepot = \App\Models\CanalDepot::actifs(); $couleurs = ['ORANGE_MONEY' => '#ff7900', 'WAVE' => '#1dc4ff', 'MOBICASH' => '#0a8f3c']; @endphp
<style>
.canal-tuile{display:block;height:100%;border:3px solid #dee2e6;border-radius:14px;padding:12px 8px;text-align:center;cursor:pointer;background:#fff;color:#212529}
.canal-radio:checked + .canal-tuile{border-color:var(--canal);box-shadow:0 0 0 3px color-mix(in srgb,var(--canal) 25%,transparent)}
.canal-radio:focus-visible + .canal-tuile{outline:2px solid #0d6efd;outline-offset:2px}
.canal-radio{position:absolute;opacity:0;pointer-events:none}
.canal-valeur{font-size:1.25rem;font-weight:800;white-space:nowrap}
.canal-tuile img{width:140px;height:140px;object-fit:contain;margin-top:8px}
</style>
<div class="row g-2">
    @forelse($canauxDepot as $canal)
    <div class="col-12 col-sm-{{ $canauxDepot->count() >= 3 ? 4 : 6 }} position-relative" style="--canal: {{ $couleurs[$canal->canal] ?? '#0d6efd' }}">
        <input type="radio" class="canal-radio" name="mode_paiement" id="{{ $prefixe }}_{{ $canal->canal }}" value="{{ $canal->canal }}" required @checked(old('mode_paiement') === $canal->canal || $canauxDepot->count() === 1)>
        <label class="canal-tuile" for="{{ $prefixe }}_{{ $canal->canal }}">
            <span class="d-block fw-bold" style="color:var(--canal)">{{ $canal->libelle }}</span>
            @if($canal->valeur)
            @if($canal->type === 'marchand')<span class="d-block small text-muted">Code marchand</span>@endif
            <span class="d-block canal-valeur">{{ $canal->valeur_affichee }}</span>
            @endif
            @if($canal->qr)
            <img src="{{ $canal->qr_url }}" alt="Code QR {{ $canal->libelle }}">
            <span class="d-block small text-muted"><i class="bx bx-scan me-1"></i>Scannez pour payer</span>
            @endif
        </label>
    </div>
    @empty
    <div class="col-12"><div class="alert alert-warning mb-0">Aucun moyen de paiement n'est disponible. Contactez l'administrateur.</div></div>
    @endforelse
</div>
