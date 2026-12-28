<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\AbonnementAtelier;
use App\Models\AbonnementPlan;
use App\Models\CanalDepot;
use App\Models\Permission;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParametreWebController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isProprietaire(), 403);

        $section = $request->string('section')->toString() ?: 'ateliers';
        $allowed = ['ateliers', 'abonnement-tarifs', 'utilisateurs', 'assigner', 'liste'];
        if (!in_array($section, $allowed, true) || ($section === 'abonnement-tarifs' && !$user->isSuperAdmin())) {
            $section = 'ateliers';
        }

        $ateliers = $user->isSuperAdmin()
            ? Atelier::with(['abonnement.plan'])->withCount(['utilisateurs', 'clients'])->orderByDesc('date_creation')->get()
            : Atelier::with(['abonnement.plan'])->withCount(['utilisateurs', 'clients'])->whereKey($user->atelier_id)->get();

        $utilisateurs = Utilisateur::with(['atelier', 'permissions'])
            ->when(!$user->isSuperAdmin(), fn ($query) => $query
                ->where('atelier_id', $user->atelier_id)
                ->where('role', '!=', 'SUPERADMIN'))
            ->orderByDesc('created_at')->get();

        $permissions = Permission::orderBy('code')->get();
        $roles = $this->rolesDisponiblesPour($user);
        $canauxDepot = $section === 'abonnement-tarifs' ? CanalDepot::orderBy('id')->get() : collect();
        $subscriptionPlans = $user->isSuperAdmin() ? AbonnementPlan::orderBy('id')->get() : collect();

        return view('parametres.index', compact(
            'section', 'ateliers', 'utilisateurs', 'permissions', 'roles', 'user', 'subscriptionPlans', 'canauxDepot'
        ));
    }

    public function storeAtelier(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'nom'       => 'required|string|max:150',
            'adresse'   => 'nullable|string|max:255',
            'email'     => 'nullable|email|max:150',
            'telephone' => 'nullable|string|max:30',
            'plan_code' => 'nullable|string|exists:abonnement_plan,code',
        ]);

        $planCode = $data['plan_code'] ?? null;
        unset($data['plan_code']);
        $data['id'] = Str::uuid();
        $data['date_creation'] = now();
        $atelier = Atelier::create($data);

        if ($planCode) {
            $plan = AbonnementPlan::where('code', $planCode)->first();
            if ($plan) {
                AbonnementAtelier::create([
                    'atelier_id'  => $atelier->id,
                    'plan_id'     => $plan->id,
                    'statut'      => 'ACTIVE',
                    'date_debut'  => now(),
                    // duree_mois <= 0 (ex: plan ACHAT) => licence à vie : pas de date de fin.
                    'date_fin'    => $plan->duree_mois > 0 ? now()->addMonths($plan->duree_mois) : null,
                ]);
            }
        }

        return back()->with('success', 'Atelier ajouté avec succès' . ($planCode ? " avec le plan $planCode activé" : ''));
    }

    public function updateAtelier(Request $request, Atelier $atelier)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'nom'       => 'required|string|max:150',
            'adresse'   => 'nullable|string|max:255',
            'email'     => 'nullable|email|max:150',
            'telephone' => 'nullable|string|max:30',
            'plan_code' => 'nullable|string|exists:abonnement_plan,code',
        ]);

        $planCode = $data['plan_code'] ?? null;
        unset($data['plan_code']);
        $atelier->update($data);

        if ($planCode) {
            $plan = AbonnementPlan::where('code', $planCode)->first();
            if ($plan) {
                $abonnement = AbonnementAtelier::where('atelier_id', $atelier->id)->first();
                if (!$abonnement) {
                    AbonnementAtelier::create([
                        'atelier_id' => $atelier->id,
                        'plan_id'    => $plan->id,
                        'statut'     => 'ACTIVE',
                        'date_debut' => now(),
                        // duree_mois <= 0 (ex: plan ACHAT) => licence à vie : pas de date de fin.
                        'date_fin'   => $plan->duree_mois > 0 ? now()->addMonths($plan->duree_mois) : null,
                    ]);
                } elseif ($abonnement->plan?->code !== $planCode) {
                    $abonnement->plan_id    = $plan->id;
                    $abonnement->statut     = 'ACTIVE';
                    $abonnement->date_debut = now();
                    $abonnement->date_fin   = $plan->duree_mois > 0 ? now()->addMonths($plan->duree_mois) : null;
                    $abonnement->save();
                }
            }
        }

        return back()->with('success', 'Atelier modifié avec succès' . ($planCode ? " — plan $planCode appliqué" : ''));
    }

    public function destroyAtelier(Atelier $atelier)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        abort_if($atelier->utilisateurs()->exists() || $atelier->clients()->exists(), 422, 'Atelier utilisé');
        $atelier->delete();
        return back()->with('success', 'Atelier supprimé');
    }

    public function storePlan(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        // duree_mois=0 autorisé = licence à vie (plan ACHAT). prix=0 autorisé.
        $data = $request->validate(['code'=>'required|string|max:50|unique:abonnement_plan,code','libelle'=>'required|string|max:150','duree_mois'=>'required|integer|min:0','prix'=>'required|numeric|min:0','devise'=>'required|string|max:10']);
        $data['code'] = strtoupper($data['code']);
        $data['devise'] = strtoupper($data['devise']);
        $data['actif'] = $request->boolean('actif', true);
        AbonnementPlan::create($data);
        return back()->with('success', 'Plan créé avec succès');
    }

    public function updatePlan(Request $request, AbonnementPlan $plan)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        // duree_mois=0 autorisé = licence à vie (plan ACHAT). prix=0 autorisé.
        $data = $request->validate(['libelle'=>'required|string|max:150','duree_mois'=>'required|integer|min:0','prix'=>'required|numeric|min:0','devise'=>'required|string|max:10']);
        $data['devise'] = strtoupper($data['devise']);
        $data['actif'] = $request->boolean('actif');
        $plan->update($data);
        return back()->with('success', 'Tarif '.$plan->code.' mis à jour');
    }

    /** Numéros, codes marchands et codes QR sur lesquels les ateliers paient leur abonnement. */
    public function updateCanaux(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        $request->validate([
            'canaux'          => 'required|array',
            'canaux.*.type'   => 'required|in:' . implode(',', array_keys(CanalDepot::TYPES)),
            'canaux.*.valeur' => ['nullable', 'string', 'max:40', 'regex:/^[0-9A-Za-z+ .-]+$/'],
            'canaux.*.actif'  => 'boolean',
            'qr.*'            => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'retirer_qr'      => 'nullable|array',
        ], [
            'canaux.*.valeur.regex' => 'Un numéro ou un code marchand ne contient que des chiffres et des lettres.',
            'qr.*'                  => 'Le code QR doit être une image PNG, JPG ou WebP de 2 Mo au plus.',
        ]);

        $canaux = CanalDepot::whereIn('canal', array_keys($request->canaux))->get();
        $retirer = $request->input('retirer_qr', []);

        // Tout vérifier avant de rien enregistrer.
        foreach ($canaux as $canal) {
            $aQr = $request->hasFile("qr.$canal->canal") || ($canal->qr && !in_array($canal->canal, $retirer, true));
            if ($request->boolean("canaux.$canal->canal.actif") && blank($request->input("canaux.$canal->canal.valeur")) && !$aQr) {
                throw ValidationException::withMessages(["canaux.$canal->canal.valeur" => "$canal->libelle : indiquez un numéro ou un code QR, ou désactivez ce canal."]);
            }
        }

        foreach ($canaux as $canal) {
            $c = $canal->canal;
            $type = $request->input("canaux.$c.type");
            $valeur = trim((string) $request->input("canaux.$c.valeur"));
            $ancienQr = $canal->qr;
            $canal->fill([
                'type'   => $type,
                'valeur' => ($type === 'numero' ? preg_replace('/[^0-9+]/', '', $valeur) : $valeur) ?: null,
                'actif'  => $request->boolean("canaux.$c.actif"),
            ]);
            if ($request->hasFile("qr.$c")) {
                $canal->qr = $request->file("qr.$c")->store('qr_depot', 'public');
            } elseif (in_array($c, $retirer, true)) {
                $canal->qr = null;
            }
            $canal->save();
            if ($ancienQr && $ancienQr !== $canal->qr) {
                Storage::disk('public')->delete($ancienQr);
            }
        }

        return back()->with('success', 'Numéros de paiement enregistrés');
    }

    public function destroyPlan(AbonnementPlan $plan)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        if (\DB::table('abonnement_atelier')->where('plan_id', $plan->id)->exists()) {
            $plan->update(['actif'=>false]);
            return back()->with('success', 'Plan désactivé, historique conservé');
        }
        $plan->delete();
        return back()->with('success', 'Plan supprimé');
    }
}
