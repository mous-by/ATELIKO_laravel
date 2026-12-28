<div class="card mt-3">
    <div class="card-header bg-primary"><h6 class="mb-0 text-white"><i class="bx bx-phone me-1"></i>Numéros de paiement de l'abonnement</h6></div>
    <div class="card-body">
        <p class="text-muted small">Les ateliers paient leur abonnement sur ces numéros. Seuls les canaux actifs leur sont montrés. Le code QR est facultatif.</p>
        <form action="{{ route('parametres.canaux.update') }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                @foreach($canauxDepot as $canal)
                @php $c = $canal->canal; $type = old("canaux.$c.type", $canal->type); @endphp
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $canal->libelle }}</strong>
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="canaux[{{ $c }}][actif]" value="0">
                                <input class="form-check-input" type="checkbox" id="actif_{{ $c }}" name="canaux[{{ $c }}][actif]" value="1" @checked(old("canaux.$c.actif", $canal->actif))>
                                <label class="form-check-label small" for="actif_{{ $c }}">Actif</label>
                            </div>
                        </div>
                        <select class="form-select form-select-sm mb-2" name="canaux[{{ $c }}][type]" aria-label="Type pour {{ $canal->libelle }}">
                            @foreach(\App\Models\CanalDepot::TYPES as $code => $libelle)
                            <option value="{{ $code }}" @selected($type === $code)>{{ $libelle }}</option>
                            @endforeach
                        </select>
                        <input type="text" class="form-control mb-2" name="canaux[{{ $c }}][valeur]" maxlength="40" value="{{ old("canaux.$c.valeur", $canal->valeur) }}" placeholder="Numéro ou code" aria-label="Numéro ou code {{ $canal->libelle }}">
                        <label class="form-label small mb-1" for="qr_{{ $c }}"><i class="bx bx-qr me-1"></i>Code QR (PNG, JPG ou WebP, 2 Mo au plus)</label>
                        @if($canal->qr)
                        <div class="text-center mb-2"><img src="{{ $canal->qr_url }}" class="img-thumbnail" style="max-height:130px" alt="Code QR {{ $canal->libelle }} actuel"></div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="retirer_qr[]" value="{{ $c }}" id="retirer_{{ $c }}">
                            <label class="form-check-label small" for="retirer_{{ $c }}">Retirer ce code QR</label>
                        </div>
                        @endif
                        <input type="file" class="form-control form-control-sm" id="qr_{{ $c }}" name="qr[{{ $c }}]" accept="image/png,image/jpeg,image/webp">
                    </div>
                </div>
                @endforeach
            </div>
            <button class="btn btn-primary mt-3"><i class="bx bx-save me-1"></i>Enregistrer les numéros</button>
        </form>
    </div>
</div>
