@extends('layouts.app')
@section('title', 'Utilisateurs')
@section('page-title', 'Gestion des utilisateurs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <span class="badge bg-primary fs-6">{{ $utilisateurs->count() }} utilisateur(s)</span>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouvelUtilisateur">
        <i class="bx bx-user-plus me-2"></i>Nouvel utilisateur
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($utilisateurs as $u)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($u->photo_url)
                                    <img src="{{ $u->photo_url }}" class="avatar-img" alt="">
                                @else
                                    <div class="avatar-img bg-primary d-flex align-items-center justify-content-center text-white">
                                        {{ strtoupper(substr($u->prenom, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <strong>{{ $u->prenom }} {{ $u->nom }}</strong>
                                </div>
                            </div>
                        </td>
                        <td>
                            @php $roleColors = ['SUPERADMIN'=>'danger','PROPRIETAIRE'=>'primary','SECRETAIRE'=>'info','TAILLEUR'=>'success']; @endphp
                            <span class="badge bg-{{ $roleColors[$u->role] ?? 'secondary' }}">{{ $u->role }}</span>
                        </td>
                        <td><small>{{ str_ends_with($u->email, '@ateliko.local') ? '—' : $u->email }}</small></td>
                        <td><small>{{ $u->telephone ?? '—' }}</small></td>
                        <td>
                            @if($u->actif)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-secondary">Inactif</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary" title="Modifier"
                                    data-bs-toggle="modal" data-bs-target="#modalEditUtilisateur"
                                    data-id="{{ $u->id }}"
                                    data-prenom="{{ $u->prenom }}"
                                    data-nom="{{ $u->nom }}"
                                    data-email="{{ str_ends_with($u->email, '@ateliko.local') ? '' : $u->email }}"
                                    data-telephone="{{ $u->telephone }}"
                                    data-role="{{ $u->role }}"
                                    data-atelier-id="{{ $u->atelier_id }}">
                                    <i class="bx bx-edit"></i>
                                </button>
                                <a href="{{ route('utilisateurs.permissions', $u->id) }}" class="btn btn-sm btn-outline-info" title="Permissions">
                                    <i class="bx bx-key"></i>
                                </a>
                                <form action="{{ route('utilisateurs.activation', $u->id) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $u->actif ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $u->actif ? 'Désactiver' : 'Activer' }}">
                                        <i class="bi bi-{{ $u->actif ? 'pause' : 'play' }}"></i>
                                    </button>
                                </form>
                                @if(Auth::user()->id !== $u->id)
                                <form action="{{ route('utilisateurs.destroy', $u->id) }}" method="POST"
                                      data-confirm="Supprimer cet utilisateur ?"
                                      data-confirm-text="Cette action est irréversible."
                                      data-confirm-btn="Supprimer">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Aucun utilisateur</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Nouvel utilisateur -->
<div class="modal fade" id="modalNouvelUtilisateur" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bx bx-user-plus me-2"></i>Nouvel utilisateur</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('utilisateurs.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_creation" value="1">
                <div class="modal-body">
                    @if($errors->any() && old('_creation'))
                    <div class="alert alert-danger">@foreach($errors->all() as $error)<div><i class="bx bx-error-circle me-1"></i>{{ $error }}</div>@endforeach</div>
                    @endif
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-medium">Prénom *</label>
                            <input type="text" name="prenom" class="form-control" value="{{ old('prenom') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">Nom *</label>
                            <input type="text" name="nom" class="form-control" value="{{ old('nom') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Email <small class="text-muted">(facultatif)</small></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium"><i class="bx bx-phone"></i> Téléphone * <small class="text-muted">(sert à se connecter)</small></label>
                            <input type="tel" inputmode="tel" name="telephone" class="form-control" value="{{ old('telephone') }}" placeholder="Ex : 70 00 00 00" required>
                        </div>
                        @if(Auth::user()->isSuperAdmin())
                        <div class="col-12">
                            <label class="form-label fw-medium">Atelier *</label>
                            <select name="atelier_id" class="form-select" required>
                                <option value="">-- Choisir un atelier --</option>
                                @foreach($ateliers as $atelier)
                                <option value="{{ $atelier->id }}" @selected(old('atelier_id') === $atelier->id)>{{ $atelier->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-6">
                            <label class="form-label fw-medium">Rôle *</label>
                            <select name="role" class="form-select" required>
                                @foreach($roles as $role)
                                <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">Mot de passe *</label>
                            <input type="password" name="mot_de_passe" class="form-control" minlength="4" placeholder="Ex : 1234" required>
                            <div class="form-text">Minimum 4 caractères. Exemple simple accepté : 1234.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Confirmer le mot de passe *</label>
                            <input type="password" name="mot_de_passe_confirmation" class="form-control" minlength="4" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-check-circle me-1"></i>Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Modifier utilisateur -->
<div class="modal fade" id="modalEditUtilisateur" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bx bx-edit me-2"></i>Modifier l'utilisateur</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEditUtilisateur" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-medium">Prénom *</label>
                            <input type="text" name="prenom" id="edit_prenom" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">Nom *</label>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Email <small class="text-muted">(facultatif)</small></label>
                            <input type="email" name="email" id="edit_email" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium"><i class="bx bx-phone"></i> Téléphone * <small class="text-muted">(sert à se connecter)</small></label>
                            <input type="tel" inputmode="tel" name="telephone" id="edit_telephone" class="form-control" required>
                        </div>
                        @if(Auth::user()->isSuperAdmin())
                        <div class="col-12">
                            <label class="form-label fw-medium">Atelier *</label>
                            <select name="atelier_id" id="edit_atelier_id" class="form-select">
                                <option value="">-- Choisir un atelier --</option>
                                @foreach($ateliers as $atelier)
                                <option value="{{ $atelier->id }}">{{ $atelier->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-6">
                            <label class="form-label fw-medium">Rôle *</label>
                            <select name="role" id="edit_role" class="form-select" required>
                                @foreach($roles as $role)
                                <option value="{{ $role }}">{{ $role }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">Nouveau mot de passe</label>
                            <input type="password" name="mot_de_passe" class="form-control" minlength="4" placeholder="Laisser vide = inchangé">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Confirmer le mot de passe</label>
                            <input type="password" name="mot_de_passe_confirmation" class="form-control" minlength="4">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-check-circle me-1"></i>Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if($errors->any() && old('_creation'))
    var elNew = document.getElementById('modalNouvelUtilisateur');
    if (elNew) new bootstrap.Modal(elNew).show();
    @endif

    var modalEditEl = document.getElementById('modalEditUtilisateur');
    if (modalEditEl) {
        modalEditEl.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) return;
            document.getElementById('edit_prenom').value    = btn.dataset.prenom    || '';
            document.getElementById('edit_nom').value       = btn.dataset.nom       || '';
            document.getElementById('edit_email').value     = btn.dataset.email     || '';
            document.getElementById('edit_telephone').value = btn.dataset.telephone || '';
            var roleEl = document.getElementById('edit_role');
            if (roleEl) {
                roleEl.value = btn.dataset.role || '';
                // Rôle non modifiable (propriétaire, SuperAdmin) : le champ est désactivé et n'est pas envoyé.
                roleEl.disabled = roleEl.value !== btn.dataset.role;
            }
            var atelierEl = document.getElementById('edit_atelier_id');
            if (atelierEl) atelierEl.value = btn.dataset.atelierId || '';
            document.getElementById('formEditUtilisateur').action = '/utilisateurs/' + btn.dataset.id;
        });
    }
});
</script>
@endpush
