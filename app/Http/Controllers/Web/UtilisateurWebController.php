<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Permission;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UtilisateurWebController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $query = Utilisateur::with(['atelier', 'permissions']);

        if (!$user->isSuperAdmin()) {
            $query->where('atelier_id', $user->atelier_id)
                ->where('role', '!=', 'SUPERADMIN');
        }

        $utilisateurs = $query->orderBy('created_at', 'desc')->get();
        $roles = $this->rolesDisponiblesPour($user);
        $ateliers = $user->isSuperAdmin() ? Atelier::orderBy('nom')->get() : collect();
        return view('utilisateurs.index', compact('utilisateurs', 'roles', 'ateliers'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $roles = $this->rolesDisponiblesPour($user);

        $rules = [
            'prenom'      => 'required|string|min:2|max:50',
            'nom'         => 'required|string|min:2|max:50',
            // La connexion se fait par téléphone : l'email est facultatif (beaucoup de tailleurs n'en ont pas).
            'email'       => 'nullable|email|unique:utilisateurs,email',
            'telephone'   => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/', 'unique:utilisateurs,telephone'],
            'mot_de_passe' => 'required|min:4|confirmed',
            'role'        => 'required|in:' . implode(',', $roles),
        ];
        if ($user->isSuperAdmin()) {
            $rules['atelier_id'] = 'required|uuid|exists:ateliers,id';
        }
        $request->validate($rules, $this->validationMessages(), $this->validationAttributes());

        $atelierId = $user->isSuperAdmin() ? $request->atelier_id : $user->atelier_id;

        $nouvelUtilisateur = Utilisateur::create([
            'id'           => Str::uuid(),
            'prenom'       => $request->prenom,
            'nom'          => $request->nom,
            'email'        => $request->email ?: Utilisateur::emailGenere($request->telephone),
            'telephone'    => $request->telephone,
            'mot_de_passe' => Hash::make($request->mot_de_passe),
            'role'         => $request->role,
            'actif'        => true,
            'atelier_id'   => $atelierId,
        ]);

        // Permissions par défaut selon le rôle
        $nouvelUtilisateur->assignerPermissionsParDefaut();

        // Les permissions par défaut suffisent : on revient à la liste, où le nouveau compte est visible.
        return redirect()
            ->route('parametres.index', ['section' => 'utilisateurs'])
            ->with('success', $nouvelUtilisateur->prenom . ' peut se connecter avec le numéro ' . $nouvelUtilisateur->telephone . '.');
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $utilisateur = $this->utilisateurGerable($user, $id);
        // Un propriétaire (ou SuperAdmin) ne change pas son propre rôle.
        $roleModifiable = $utilisateur->id !== $user->id && !$utilisateur->isSuperAdmin();
        $roles = $this->rolesDisponiblesPour($user);

        $rules = [
            'prenom'    => 'required|string|min:2|max:50',
            'nom'       => 'required|string|min:2|max:50',
            'email'     => 'nullable|email|unique:utilisateurs,email,' . $id,
            'telephone' => 'required|string|max:30|unique:utilisateurs,telephone,' . $id,
            'role'      => $roleModifiable ? 'required|in:' . implode(',', $roles) : 'nullable',
            'mot_de_passe' => 'nullable|min:4|confirmed',
            'atelier_id' => 'nullable|uuid|exists:ateliers,id',
        ];

        $request->validate($rules, $this->validationMessages(), $this->validationAttributes());

        $data = $request->only(['prenom', 'nom', 'telephone']);
        if ($request->filled('email')) {
            $data['email'] = $request->email;
        }
        if ($roleModifiable) {
            $data['role'] = $request->role;
            if ($user->isSuperAdmin() && $request->filled('atelier_id')) {
                $data['atelier_id'] = $request->atelier_id;
            }
        }
        if ($request->filled('mot_de_passe')) {
            $data['mot_de_passe'] = Hash::make($request->mot_de_passe);
        }

        $changeRole = isset($data['role']) && $data['role'] !== $utilisateur->role;
        $utilisateur->update($data);
        if ($changeRole) {
            $utilisateur->assignerPermissionsParDefaut();
        }

        return back()->with('success', 'Utilisateur mis à jour');
    }

    public function destroy($id)
    {
        abort_if(Auth::id() === $id, 422, 'Vous ne pouvez pas supprimer votre propre compte');
        $this->utilisateurGerable(Auth::user(), $id)->delete();
        return redirect()->route('utilisateurs.index')->with('success', 'Utilisateur supprimé');
    }

    public function toggleActivation($id)
    {
        abort_if(Auth::id() === $id, 422, 'Vous ne pouvez pas désactiver votre propre compte');
        $utilisateur = $this->utilisateurGerable(Auth::user(), $id);
        $utilisateur->update(['actif' => !$utilisateur->actif]);
        $msg = $utilisateur->actif ? 'Utilisateur activé' : 'Utilisateur désactivé';
        return redirect()->back()->with('success', $msg);
    }

    public function permissions($id)
    {
        $utilisateur = $this->utilisateurGerable(Auth::user(), $id)->load('permissions');
        $allPermissions = Permission::orderBy('code')->get();
        return view('utilisateurs.permissions', compact('utilisateur', 'allPermissions'));
    }

    public function savePermissions(Request $request, $id)
    {
        $utilisateur = $this->utilisateurGerable(Auth::user(), $id);
        $permissionIds = $utilisateur->isSuperAdmin()
            ? Permission::pluck('id')
            : Permission::whereIn('code', $request->permissions ?? [])->pluck('id');
        $utilisateur->permissions()->sync($permissionIds);

        // Rester sur la page d'origine (assigner ou standalone)
        $previous = url()->previous();
        $fallback = route('utilisateurs.permissions', $id);
        return redirect($previous ?: $fallback)->with('success', 'Permissions mises à jour');
    }

    public function profile()
    {
        $user = Auth::user()->load('atelier');
        return view('utilisateurs.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'prenom' => 'required|string|max:50',
            'nom' => 'required|string|max:50',
            'telephone' => 'nullable|string|max:30|unique:utilisateurs,telephone,' . $user->id,
            'photo' => 'nullable|image|max:5120',
        ], $this->validationMessages(), $this->validationAttributes());

        $user->update($request->only(['prenom', 'nom', 'telephone']));

        if ($request->hasFile('photo')) {
            if ($user->photo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->photo_path);
            }
            $path = $request->file('photo')->store('user_photo', 'public');
            $user->update(['photo_path' => $path]);
        }

        return redirect()->route('profile')->with('success', 'Profil mis à jour');
    }

    public function uploadPhoto(Request $request)
    {
        $request->validate(['photo' => 'required|image|max:5120']);
        $user = Auth::user();
        if ($user->photo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->photo_path);
        }
        $path = $request->file('photo')->store('user_photo', 'public');
        $user->update(['photo_path' => $path]);
        return redirect()->route('profile')->with('success', 'Photo de profil mise à jour');
    }

    public function deletePhoto()
    {
        $user = Auth::user();
        if ($user->photo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->photo_path);
            $user->update(['photo_path' => null]);
        }
        return redirect()->route('profile')->with('success', 'Photo supprimée');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:4|confirmed',
        ], $this->validationMessages(), $this->validationAttributes());

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->mot_de_passe)) {
            return back()->withErrors(['current_password' => 'Mot de passe actuel incorrect']);
        }

        $user->update(['mot_de_passe' => Hash::make($request->new_password)]);
        return redirect()->route('profile')->with('success', 'Mot de passe modifié');
    }

    private function validationMessages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'email' => 'Le champ :attribute doit être une adresse email valide.',
            'unique' => 'Ce :attribute est déjà utilisé par un autre compte.',
            'regex' => 'Le :attribute ne doit contenir que des chiffres.',
            'min' => 'Le champ :attribute doit contenir au moins :min caractères.',
            'max' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
            'in' => 'La valeur choisie pour :attribute est invalide.',
            'uuid' => 'La valeur choisie pour :attribute est invalide.',
            'exists' => 'La valeur choisie pour :attribute est introuvable.',
        ];
    }

    private function validationAttributes(): array
    {
        return [
            'prenom' => 'prénom',
            'nom' => 'nom',
            'email' => 'email',
            'telephone' => 'téléphone',
            'mot_de_passe' => 'mot de passe',
            'new_password' => 'nouveau mot de passe',
            'current_password' => 'mot de passe actuel',
            'role' => 'rôle',
            'atelier_id' => 'atelier',
        ];
    }
}
