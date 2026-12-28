@extends('layouts.app')
@section('title', 'Rendez-vous')
@section('page-title', 'Rendez-vous')

@php
$typesRdv = [
    'LIVRAISON' => ['🎁', 'Livraison'],
    'ESSAYAGE' => ['👗', 'Essayage'],
    'RETOUCHE' => ['✂️', 'Retouche'],
    'AUTRE' => ['📌', 'Autre'],
];
@endphp

@push('styles')
<style>
/* Écran conçu pour être compris sans lire : images, couleurs, grosses touches et lecture à voix haute. */
.rdv-filtres{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.rdv-filtre{border:3px solid transparent;border-radius:16px;padding:10px 4px;text-align:center;background:#fff;color:#212529;font-weight:700;box-shadow:0 1px 4px rgba(0,0,0,.1)}
.rdv-filtre span{display:block;font-size:1.9rem;line-height:1.2}
.rdv-filtre b{font-size:1.3rem}
.rdv-filtre.actif{border-color:#0d6efd;background:#e7f1ff;color:#084298}
.rdv-nouveau{width:100%;border:0;border-radius:16px;background:#0d6efd;color:#fff;font-size:1.35rem;font-weight:800;padding:14px;margin:14px 0}
.rdv-carte{--c:#0d6efd;background:#fff;color:#212529;border-radius:18px;border:3px solid var(--c);overflow:hidden;height:100%;display:flex;flex-direction:column}
.rdv-attente{--c:#0d6efd}.rdv-retard{--c:#dc3545}.rdv-pret{--c:#198754}.rdv-termine,.rdv-annule{--c:#6c757d}
.rdv-carte header{background:var(--c);color:#fff;display:flex;justify-content:space-between;align-items:center;padding:6px 12px}
.rdv-etat{font-size:1.15rem;font-weight:800}
.rdv-parler{border:0;border-radius:50%;width:44px;height:44px;font-size:1.3rem;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.25);flex-shrink:0}
.rdv-parler.parle{background:#ffe69c}
.sans-voix .rdv-parler{display:none}
.rdv-corps{display:flex;gap:12px;padding:12px;align-items:center}
.rdv-photo{width:84px;height:84px;border-radius:14px;object-fit:cover;background:#f1f3f5;font-size:2.8rem;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.rdv-infos{flex:1;min-width:0}
.rdv-nom{font-size:1.25rem;font-weight:800;line-height:1.2;overflow-wrap:anywhere}
.rdv-type{font-size:1.05rem}
.rdv-argent{font-size:1.15rem;font-weight:800}
.rdv-date{width:66px;text-align:center;border:2px solid #dee2e6;border-radius:12px;overflow:hidden;flex-shrink:0;line-height:1.15}
.rdv-date span{display:block}
.rdv-date-jour{background:var(--c);color:#fff;font-weight:700;font-size:.85rem;padding:2px}
.rdv-date-num{font-size:1.9rem;font-weight:900}
.rdv-date-mois{font-size:.85rem;padding-bottom:3px}
.rdv-quand{padding:0 12px 8px;font-size:1.15rem;font-weight:700}
.rdv-notes{padding:0 12px 8px;color:#495057}
.rdv-carte footer{margin-top:auto;padding:0 12px 12px}
.rdv-principal{width:100%;border:0;border-radius:14px;color:#fff;font-size:1.25rem;font-weight:800;padding:13px;margin-bottom:10px}
.rdv-ronds{display:flex;gap:8px}
.rdv-ronds>*{flex:1;min-width:0}
.rdv-rond{display:block;width:100%;border:0;border-radius:12px;background:#f1f3f5;color:#212529;text-align:center;font-size:.8rem;font-weight:600;padding:8px 2px}
.rdv-rond span{display:block;font-size:1.6rem;line-height:1.2}
.rdv-etape{display:flex;align-items:center;gap:10px;font-size:1.25rem;font-weight:800;margin:18px 0 8px}
.rdv-etape:first-child{margin-top:0}
.rdv-touche{border:3px solid #dee2e6;border-radius:14px;background:#fff;color:#212529;padding:8px 2px;text-align:center;min-height:62px}
.rdv-touche small,.rdv-touche b,.rdv-touche span{display:block;line-height:1.2}
.rdv-touche b{font-size:1.35rem}
.rdv-touche span{font-size:1.4rem}
.rdv-touche.choisi{border-color:#198754;background:#d1e7dd;color:#0a3622}
.rdv-touche:disabled{opacity:.3}
.rdv-jours{display:grid;grid-template-columns:repeat(auto-fill,minmax(66px,1fr));gap:8px}
.rdv-heures{display:grid;grid-template-columns:repeat(auto-fill,minmax(62px,1fr));gap:8px}
.rdv-types{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.rdv-types .rdv-touche span{font-size:2rem}
.rdv-autre{display:flex;align-items:center;gap:10px;margin-top:8px;font-weight:600;white-space:nowrap}
.rdv-clients{max-height:270px;overflow:auto;display:grid;gap:8px}
.rdv-client{display:flex;align-items:center;gap:12px;text-align:left;padding:8px 12px;min-height:0}
.rdv-client b{font-size:1.1rem}
.rdv-avatar{width:48px;height:48px;border-radius:50%;object-fit:cover;color:#fff;font-weight:800;font-size:1.2rem;display:flex!important;align-items:center;justify-content:center;flex-shrink:0}
.rdv-habits{display:flex;gap:8px;overflow:auto}
.rdv-habits .rdv-touche{width:104px;flex-shrink:0}
.rdv-habits img{width:88px;height:88px;object-fit:cover;border-radius:10px}
.rdv-habits .rdv-touche span{font-size:3rem;height:88px;display:flex;align-items:center;justify-content:center}
html.dark-theme .rdv-carte,html.dark-theme .rdv-filtre,html.dark-theme .rdv-touche{background:#1f2230;color:#e4e5e6}
html.dark-theme .rdv-rond,html.dark-theme .rdv-photo{background:#2a2d3e;color:#e4e5e6}
html.dark-theme .rdv-notes{color:#b8bec7}
html.dark-theme .rdv-filtre.actif{background:#17315c;color:#fff}
html.dark-theme .rdv-touche.choisi{background:#14452f;color:#fff}
/* Le formulaire est entre .modal-content et .modal-body : c'est le corps qui doit défiler, pas la fenêtre */
#modalNouveauRdv .modal-content, #modalDeplacer .modal-content { max-height: 100vh; max-height: 100dvh; overflow: hidden; }
#modalNouveauRdv form, #modalDeplacer form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; }
#modalNouveauRdv .modal-body, #modalDeplacer .modal-body { overflow-y: auto; min-height: 0; }
#modalNouveauRdv .modal-footer, #modalDeplacer .modal-footer { flex-shrink: 0; }
</style>
@endpush

@section('content')
<nav class="rdv-filtres" aria-label="Filtrer les rendez-vous">
    @foreach(['aujourd_hui' => ['☀️', "Aujourd'hui"], 'a_faire' => ['🧵', 'À faire'], 'tous' => ['📚', 'Tous']] as $code => [$ic, $label])
    <a href="{{ route('rendezvous.index', ['filter' => $code]) }}" class="rdv-filtre {{ $filter === $code ? 'actif' : '' }}" @if($filter === $code) aria-current="page" @endif>
        <span>{{ $ic }}</span>{{ $label }} <b>{{ $compteurs[$code] }}</b>
    </a>
    @endforeach
</nav>

<button type="button" class="rdv-nouveau" data-bs-toggle="modal" data-bs-target="#modalNouveauRdv">➕ 📅 Nouveau rendez-vous</button>

@if($rendezvous->isEmpty())
<div class="text-center py-5 text-muted"><div style="font-size:4rem">📭</div><h5>Aucun rendez-vous</h5></div>
@else
<div class="row g-3">
    @foreach($rendezvous as $rdv)
    @include('rendezvous.partials.carte')
    @endforeach
</div>
<div class="p-3 d-flex justify-content-center">{{ $rendezvous->links() }}</div>
@endif

<!-- Nouveau rendez-vous -->
<div class="modal fade" id="modalNouveauRdv" tabindex="-1" aria-label="Nouveau rendez-vous">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white">➕ 📅 Nouveau rendez-vous</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="formNouveauRdv" action="{{ route('rendezvous.store') }}" method="POST">
                @csrf
                <input type="hidden" name="client_id" id="rdvClientId">
                <input type="hidden" name="mesure_id" id="rdvMesureId">
                <input type="hidden" name="type_rendezvous" id="rdvType" value="LIVRAISON">
                <div class="modal-body">
                    <div class="rdv-etape">👤 Quel client ? <button type="button" class="rdv-parler" data-parler="Quel client ? Touchez le client." aria-label="Écouter">🔊</button></div>
                    <input type="search" id="rdvRecherche" class="form-control form-control-lg mb-2" placeholder="🔍 Nom ou téléphone" aria-label="Chercher un client" autocomplete="off">
                    <div class="rdv-clients" id="rdvClients">
                        @forelse($clients as $client)
                        @php $nomClient = trim($client->prenom . ' ' . $client->nom); @endphp
                        <button type="button" class="rdv-touche rdv-client" data-client="{{ $client->id }}" data-dire="{{ $nomClient }}" data-cherche="{{ Str::lower($nomClient . ' ' . $client->contact) }}">
                            @if($client->photo_url)
                            <img src="{{ $client->photo_url }}" class="rdv-avatar" alt="" loading="lazy">
                            @else
                            <span class="rdv-avatar" style="background:hsl({{ crc32($client->id) % 360 }} 55% 40%)">{{ mb_strtoupper(mb_substr($client->prenom, 0, 1) . mb_substr($client->nom, 0, 1)) }}</span>
                            @endif
                            <div><b>{{ $nomClient }}</b><small>{{ $client->contact ? '📞 ' . $client->contact : '' }}</small></div>
                        </button>
                        @empty
                        <a href="{{ route('clients.create') }}" class="btn btn-primary btn-lg">👤➕ Ajouter un client</a>
                        @endforelse
                    </div>

                    <div id="rdvHabitsZone" class="d-none">
                        <div class="rdv-etape">👕 Quel habit ? <button type="button" class="rdv-parler" data-parler="Quel habit ? Touchez la photo de l'habit." aria-label="Écouter">🔊</button></div>
                        <div class="rdv-habits" id="rdvHabits"></div>
                    </div>

                    <div class="rdv-etape">❓ Pourquoi ? <button type="button" class="rdv-parler" data-parler="Pourquoi ? Livraison, essayage, retouche, ou autre." aria-label="Écouter">🔊</button></div>
                    <div class="rdv-types">
                        @foreach($types as $type)
                        <button type="button" class="rdv-touche {{ $loop->first ? 'choisi' : '' }}" data-type="{{ $type }}" data-dire="{{ $typesRdv[$type][1] }}"><span>{{ $typesRdv[$type][0] }}</span><small>{{ $typesRdv[$type][1] }}</small></button>
                        @endforeach
                    </div>

                    <div class="mt-3">@include('rendezvous.partials.choix-date')</div>

                    <details class="mt-3"><summary>📝 Ajouter une note</summary><textarea name="notes" class="form-control mt-2" rows="2" aria-label="Note"></textarea></details>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="rdv-principal bg-success m-0">✅ Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Déplacer un rendez-vous -->
<div class="modal fade" id="modalDeplacer" tabindex="-1" aria-label="Déplacer le rendez-vous">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white">📅 <span id="deplacerNom"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="formDeplacer" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">@include('rendezvous.partials.choix-date')</div>
                <div class="modal-footer"><button type="submit" class="rdv-principal bg-success m-0">✅ Enregistrer</button></div>
            </form>
        </div>
    </div>
</div>
@endsection

@php
$habitsParClient = $clients->mapWithKeys(fn ($c) => [
    $c->id => $c->mesures->map(fn ($m) => [
        'id' => $m->id,
        'nom' => $m->modele_nom ?: ucfirst(strtolower($m->type_vetement ?? 'Habit')),
        'type' => strtoupper($m->type_vetement ?? ''),
        'photo' => $m->habit_photo_url ?: $m->photo_url,
    ])->values(),
]);
@endphp

@push('scripts')
<script>
(function () {
    const qs = (s, r = document) => r.querySelector(s), tous = (s, r = document) => [...r.querySelectorAll(s)];
    const habitsParClient = @json($habitsParClient);

    // ── Lecture à voix haute (voix du téléphone)
    const voix = 'speechSynthesis' in window;
    if (!voix) document.body.classList.add('sans-voix');
    function dire(texte, bouton) {
        if (!voix || !texte) return;
        speechSynthesis.cancel();
        const m = new SpeechSynthesisUtterance(texte);
        m.lang = 'fr-FR'; m.rate = .9;
        if (bouton) { bouton.classList.add('parle'); m.onend = m.onerror = () => bouton.classList.remove('parle'); }
        speechSynthesis.speak(m);
    }
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-parler]');
        if (b) dire(b.dataset.parler, b);
    });

    function choisir(bouton, groupe) {
        tous('.rdv-touche.choisi', groupe).forEach(b => b.classList.remove('choisi'));
        if (bouton) { bouton.classList.add('choisi'); dire(bouton.dataset.dire); }
    }

    // ── Jour et heure
    function initDate(zone) {
        let jour = '', heure = '';
        const jours = qs('.rdv-jours', zone), heures = qs('.rdv-heures', zone);
        const autreJour = qs('.choix-autre-jour', zone), autreHeure = qs('.choix-autre-heure', zone);
        function maj() {
            // Les heures déjà passées aujourd'hui ne peuvent pas être choisies.
            const n = new Date(), p = v => String(v).padStart(2, '0');
            const auj = `${n.getFullYear()}-${p(n.getMonth() + 1)}-${p(n.getDate())}`, maintenant = `${p(n.getHours())}:${p(n.getMinutes())}`;
            tous('[data-heure]', heures).forEach(b => {
                b.disabled = jour === auj && b.dataset.heure <= maintenant;
                if (b.disabled && b.classList.contains('choisi')) { b.classList.remove('choisi'); heure = ''; }
            });
            qs('.choix-valeur', zone).value = jour && heure ? `${jour}T${heure}` : '';
        }
        jours.addEventListener('click', e => { const b = e.target.closest('[data-jour]'); if (b) { choisir(b, jours); jour = b.dataset.jour; autreJour.value = ''; maj(); } });
        heures.addEventListener('click', e => { const b = e.target.closest('[data-heure]'); if (b) { choisir(b, heures); heure = b.dataset.heure; autreHeure.value = ''; maj(); } });
        autreJour.addEventListener('change', () => { choisir(null, jours); jour = autreJour.value; maj(); });
        autreHeure.addEventListener('change', () => { choisir(null, heures); heure = autreHeure.value; maj(); });
        return {
            manque: () => !jour ? 'Touchez un jour.' : !heure ? 'Touchez une heure.' : '',
            heure(h) {
                choisir(null, jours); choisir(null, heures); jour = ''; autreJour.value = ''; heure = h;
                const b = qs(`[data-heure="${h}"]`, heures);
                if (b) { b.classList.add('choisi'); autreHeure.value = ''; } else autreHeure.value = h;
                maj();
            }
        };
    }
    const dateNouveau = initDate(qs('#modalNouveauRdv .choix-date')), dateDeplacer = initDate(qs('#modalDeplacer .choix-date'));
    function avertir(texte) { dire(texte); swalError(texte); }

    // ── Client, habit, raison
    qs('#rdvRecherche').addEventListener('input', e => {
        const t = e.target.value.trim().toLowerCase();
        tous('[data-client]').forEach(b => b.classList.toggle('d-none', !b.dataset.cherche.includes(t)));
    });
    qs('#rdvClients').addEventListener('click', e => {
        const b = e.target.closest('[data-client]');
        if (!b) return;
        choisir(b, qs('#rdvClients'));
        qs('#rdvClientId').value = b.dataset.client;
        qs('#rdvMesureId').value = '';
        const habits = habitsParClient[b.dataset.client] || [], zone = qs('#rdvHabits');
        zone.innerHTML = '';
        habits.forEach(h => {
            const t = document.createElement('button');
            t.type = 'button'; t.className = 'rdv-touche'; t.dataset.mesure = h.id; t.dataset.dire = h.nom;
            const dessin = () => Object.assign(document.createElement('span'), { textContent: { ROBE: '👗', JUPE: '👗', HOMME: '👔' }[h.type] || '🧵' });
            if (h.photo) {
                const img = Object.assign(new Image(), { src: h.photo, alt: '' });
                img.onerror = () => img.replaceWith(dessin());
                t.append(img);
            } else t.append(dessin());
            t.append(Object.assign(document.createElement('small'), { textContent: h.nom }));
            zone.append(t);
        });
        if (habits.length === 1) { zone.firstChild.classList.add('choisi'); qs('#rdvMesureId').value = habits[0].id; }
        qs('#rdvHabitsZone').classList.toggle('d-none', !habits.length);
    });
    qs('#rdvHabits').addEventListener('click', e => {
        const b = e.target.closest('[data-mesure]');
        if (b) { choisir(b, qs('#rdvHabits')); qs('#rdvMesureId').value = b.dataset.mesure; }
    });
    qs('.rdv-types').addEventListener('click', e => {
        const b = e.target.closest('[data-type]');
        if (b) { choisir(b, qs('.rdv-types')); qs('#rdvType').value = b.dataset.type; }
    });

    // ── Enregistrer / marquer prêt
    async function envoyer(url, options, bouton) {
        const libelle = bouton.innerHTML;
        bouton.disabled = true;
        bouton.innerHTML = '<span class="spinner-border"></span>';
        try {
            const resp = await fetch(url, Object.assign({}, options, { headers: Object.assign({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, options.headers) }));
            const json = await resp.json().catch(() => ({}));
            if (!resp.ok) throw new Error(json.message || 'Erreur. Veuillez réessayer.');
            tous('.modal.show').forEach(m => bootstrap.Modal.getInstance(m)?.hide());
            if (json.receipt && window.showReceiptPopup) await window.showReceiptPopup(json.receipt);
            window.location.reload();
        } catch (err) {
            avertir(err.message);
            bouton.disabled = false;
            bouton.innerHTML = libelle;
        }
    }
    qs('#formNouveauRdv').addEventListener('submit', e => {
        e.preventDefault();
        const manque = !qs('#rdvClientId').value ? 'Touchez un client.' : dateNouveau.manque();
        if (manque) return avertir(manque);
        envoyer(e.target.action, { method: 'POST', body: new FormData(e.target) }, qs('[type=submit]', e.target));
    });
    tous('.btn-rdv-pret').forEach(b => b.addEventListener('click', () =>
        envoyer(b.dataset.url, { method: 'PATCH', headers: { 'X-CSRF-TOKEN': qs('meta[name="csrf-token"]').content } }, b)));

    // ── Déplacer
    tous('.btn-rdv-deplacer').forEach(b => b.addEventListener('click', () => {
        qs('#formDeplacer').action = b.dataset.url;
        qs('#deplacerNom').textContent = b.dataset.nom;
        dateDeplacer.heure(b.dataset.heure);
        bootstrap.Modal.getOrCreateInstance(qs('#modalDeplacer')).show();
    }));
    qs('#formDeplacer').addEventListener('submit', e => {
        const manque = dateDeplacer.manque();
        if (manque) { e.preventDefault(); avertir(manque); }
    });
})();
</script>
@endpush
