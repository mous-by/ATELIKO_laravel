{{-- Choix du jour puis de l'heure par grosses touches. Remplit le champ caché date_rdv. --}}
<div class="choix-date">
    <div class="rdv-etape">📅 Quel jour ? <button type="button" class="rdv-parler" data-parler="Quel jour ? Touchez un jour." aria-label="Écouter">🔊</button></div>
    <div class="rdv-jours">
        @for($i = 0; $i < 14; $i++)
        @php $j = today()->addDays($i)->locale('fr'); @endphp
        <button type="button" class="rdv-touche" data-jour="{{ $j->format('Y-m-d') }}" data-dire="{{ $i === 0 ? "Aujourd'hui" : ($i === 1 ? 'Demain' : $j->translatedFormat('l j F')) }}">
            <small>{{ $i === 0 ? 'Auj.' : ($i === 1 ? 'Demain' : ucfirst($j->translatedFormat('D'))) }}</small>
            <b>{{ $j->format('j') }}</b>
            <small>{{ $j->translatedFormat('M') }}</small>
        </button>
        @endfor
    </div>
    <label class="rdv-autre">➕ Autre jour <input type="date" class="form-control choix-autre-jour" min="{{ today()->format('Y-m-d') }}"></label>

    <div class="rdv-etape">🕒 Quelle heure ? <button type="button" class="rdv-parler" data-parler="Quelle heure ? Touchez une heure." aria-label="Écouter">🔊</button></div>
    <div class="rdv-heures">
        @foreach([8 => '🌅', 9 => '🌅', 10 => '🌅', 11 => '🌅', 12 => '☀️', 13 => '☀️', 14 => '☀️', 15 => '☀️', 16 => '☀️', 17 => '🌇', 18 => '🌇', 19 => '🌙', 20 => '🌙'] as $h => $ic)
        <button type="button" class="rdv-touche" data-heure="{{ sprintf('%02d:00', $h) }}" data-dire="{{ $h }} heures"><span>{{ $ic }}</span><b>{{ $h }}h</b></button>
        @endforeach
    </div>
    <label class="rdv-autre">➕ Autre heure <input type="time" class="form-control choix-autre-heure"></label>
    <input type="hidden" name="date_rdv" class="choix-valeur">
</div>
