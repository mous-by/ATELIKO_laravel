@php
    $clientRdv = $rdv->client;
    $p = $clientRdv?->resumePaiement() ?? ['resteAPayer' => 0, 'prixADefinir' => false, 'estSolde' => false];
    $date = $rdv->date_rdv->copy()->locale('fr');
    $ouvert = !in_array($rdv->statut, ['ANNULE', 'TERMINE']);
    $enRetard = $ouvert && $date->lt(today());
    $jours = (int) today()->diffInDays($date->copy()->startOfDay(), false);
    $quand = match (true) {
        $jours === 0 => "Aujourd'hui",
        $jours === 1 => 'Demain',
        $jours === -1 => 'Hier',
        $jours > 1 && $jours < 7 => 'Dans ' . $jours . ' jours',
        $jours < -1 => 'Il y a ' . abs($jours) . ' jours',
        default => ucfirst($date->translatedFormat('l')),
    };
    [$icone, $typeLabel] = $typesRdv[$rdv->type_rendezvous] ?? $typesRdv['AUTRE'];
    $etat = match (true) {
        $rdv->statut === 'ANNULE' => ['annule', '❌', 'Annulé'],
        $rdv->statut === 'TERMINE' => ['termine', '✅', 'Récupéré'],
        $rdv->statut === 'PRET' => ['pret', '🎁', 'Habit prêt'],
        $enRetard => ['retard', '⚠️', 'En retard'],
        default => ['attente', '🧵', 'En couture'],
    };
    $habit = $rdv->mesure ?? $clientRdv?->mesures->last();
    $photo = $habit?->habit_photo_url ?: ($habit?->photo_url ?: $clientRdv?->photo_url);
    $nom = trim(($clientRdv?->prenom ?? '') . ' ' . ($clientRdv?->nom ?? '')) ?: 'Client';
    $tel = preg_replace('/[^0-9+]/', '', (string) $clientRdv?->contact);
    $argent = $p['prixADefinir'] ? 'Le prix est à définir.'
        : ($p['resteAPayer'] > 0 ? 'Il reste ' . number_format($p['resteAPayer'], 0, ',', ' ') . ' francs à payer.' : ($p['estSolde'] ? 'Tout est payé.' : ''));
    $parole = "$nom. $typeLabel, $quand, " . $date->translatedFormat('l j F') . ' à ' . $date->format('G') . ' heures' . ($date->minute ? ' ' . $date->minute : '') . ". {$etat[2]}. $argent";
@endphp
<div class="col-12 col-md-6 col-xxl-4">
    <article class="rdv-carte rdv-{{ $etat[0] }}">
        <header>
            <span class="rdv-etat">{{ $etat[1] }} {{ $etat[2] }}</span>
            <button type="button" class="rdv-parler" data-parler="{{ $parole }}" aria-label="Écouter ce rendez-vous">🔊</button>
        </header>
        <div class="rdv-corps">
            @if($photo)
            <img src="{{ $photo }}" class="rdv-photo" alt="" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'rdv-photo',textContent:'{{ $icone }}'}))">
            @else
            <div class="rdv-photo">{{ $icone }}</div>
            @endif
            <div class="rdv-infos">
                <div class="rdv-nom">{{ $nom }}</div>
                <div class="rdv-type">{{ $icone }} {{ $typeLabel }}</div>
                @if($p['prixADefinir'])
                <div class="rdv-argent text-warning-emphasis">🏷️ Prix à définir</div>
                @elseif($p['resteAPayer'] > 0)
                <div class="rdv-argent text-danger">💰 {{ number_format($p['resteAPayer'], 0, ',', ' ') }} F</div>
                @elseif($p['estSolde'])
                <div class="rdv-argent text-success">💰 ✅</div>
                @endif
            </div>
            <div class="rdv-date">
                <span class="rdv-date-jour">{{ $date->translatedFormat('D') }}</span>
                <span class="rdv-date-num">{{ $date->format('j') }}</span>
                <span class="rdv-date-mois">{{ $date->translatedFormat('M') }}</span>
            </div>
        </div>
        <div class="rdv-quand">📅 {{ $quand }} &nbsp; 🕒 {{ $date->format('H:i') }}</div>
        @if($rdv->notes && $rdv->notes !== 'Rendez-vous de livraison automatique')
        <div class="rdv-notes">📝 {{ Str::limit($rdv->notes, 80) }}</div>
        @endif
        <footer>
            @if(in_array($rdv->statut, ['PLANIFIE', 'CONFIRME']))
            <button type="button" class="rdv-principal bg-success btn-rdv-pret" data-url="{{ route('rendezvous.pret', $rdv->id) }}">🎁 Habit prêt</button>
            @elseif($rdv->statut === 'PRET')
            <form action="{{ route('rendezvous.statut', $rdv->id) }}" method="POST" data-confirm="🛍️ {{ $nom }} a pris l'habit ?" data-confirm-icon="question" data-confirm-color="#198754" data-confirm-btn="✅ Oui">
                @csrf @method('PATCH')
                <input type="hidden" name="statut" value="TERMINE">
                <button class="rdv-principal bg-primary">🛍️ Client a récupéré</button>
            </form>
            @endif
            <div class="rdv-ronds">
                @if($tel)
                <a class="rdv-rond" href="tel:{{ $tel }}" aria-label="Appeler {{ $nom }}"><span>📞</span>Appeler</a>
                @endif
                @if($rdv->statut === 'PLANIFIE')
                <form action="{{ route('rendezvous.statut', $rdv->id) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="statut" value="CONFIRME">
                    <button class="rdv-rond"><span>👍</span>Confirmer</button>
                </form>
                @endif
                @if($ouvert)
                <button type="button" class="rdv-rond btn-rdv-deplacer" data-url="{{ route('rendezvous.update', $rdv->id) }}" data-nom="{{ $nom }}" data-heure="{{ $date->format('H:i') }}"><span>📅</span>Déplacer</button>
                <form action="{{ route('rendezvous.statut', $rdv->id) }}" method="POST" data-confirm="❌ Annuler le rendez-vous de {{ $nom }} ?" data-confirm-btn="❌ Oui, annuler">
                    @csrf @method('PATCH')
                    <input type="hidden" name="statut" value="ANNULE">
                    <button class="rdv-rond"><span>❌</span>Annuler</button>
                </form>
                @endif
            </div>
        </footer>
    </article>
</div>
