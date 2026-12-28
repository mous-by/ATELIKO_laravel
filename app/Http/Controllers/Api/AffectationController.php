<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Client;
use App\Models\Mesure;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AffectationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $atelierId = $this->atelierAutorise($user, $request->query('atelierId'));
        $role = $user->role;

        $query = Affectation::with(['client', 'mesure', 'tailleur', 'createur'])
            ->where('atelier_id', $atelierId);

        if ($role === 'TAILLEUR') {
            $query->where('tailleur_id', $user->id);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('tailleurId') && $role !== 'TAILLEUR') {
            $query->where('tailleur_id', $request->tailleurId);
        }

        $affectations = $query->orderBy('date_creation', 'desc')->get();

        return response()->json([
            'data' => $affectations->map(fn($a) => $this->format($a)),
            'message' => 'Affectations récupérées',
        ]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->isTailleur(), 403);
        $request->validate([
            'clientId' => 'required|uuid|exists:clients,id',
            'mesureId' => 'required|uuid|exists:mesures,id',
            'tailleurId' => 'required|uuid|exists:utilisateurs,id',
            'atelierId' => 'required|uuid|exists:ateliers,id',
        ]);

        $user = $request->user();
        $atelierId = $this->atelierAutorise($user, $request->atelierId);

        // Client, mesure et tailleur doivent tous appartenir au même atelier.
        $mesure = Mesure::where('atelier_id', $atelierId)->where('client_id', $request->clientId)->findOrFail($request->mesureId);
        $tailleur = Utilisateur::where('atelier_id', $atelierId)->where('role', 'TAILLEUR')->findOrFail($request->tailleurId);

        $affectation = Affectation::create([
            'id' => Str::uuid(),
            'client_id' => $mesure->client_id,
            'mesure_id' => $mesure->id,
            'tailleur_id' => $tailleur->id,
            'atelier_id' => $atelierId,
            'createur_id' => $user->id,
            'prix_tailleur' => $request->prixTailleur,
            'date_echeance' => $request->dateEcheance,
            'statut' => 'EN_ATTENTE',
        ]);

        // Marquer la mesure comme affectée
        $mesure->update(['affecte' => true]);

        return response()->json([
            'data' => $this->format($affectation->load(['client', 'mesure', 'tailleur'])),
            'message' => 'Affectation créée',
        ], 201);
    }

    public function updateStatut(Request $request, $affectationId)
    {
        $request->validate(['statut' => 'required|in:EN_ATTENTE,EN_COURS,TERMINE,VALIDE,ANNULE']);

        $user = $request->user();
        $affectation = Affectation::where('atelier_id', $user->atelier_id)
            ->when($user->isTailleur(), fn ($q) => $q->where('tailleur_id', $user->id))
            ->findOrFail($affectationId);
        $newStatut = $request->statut;

        $updates = ['statut' => $newStatut];

        if ($newStatut === 'EN_COURS') {
            $updates['date_debut_reelle'] = now();
        } elseif ($newStatut === 'TERMINE') {
            $updates['date_fin_reelle'] = now();
        } elseif ($newStatut === 'VALIDE') {
            $updates['date_validation'] = now();
        } elseif ($newStatut === 'ANNULE') {
            // Libérer la mesure
            Mesure::where('id', $affectation->mesure_id)->update(['affecte' => false]);
        }

        $affectation->update($updates);

        return response()->json([
            'data' => $this->format($affectation->fresh()->load(['client', 'mesure', 'tailleur'])),
            'message' => 'Statut mis à jour',
        ]);
    }

    public function destroy(Request $request, $affectationId)
    {
        abort_if($request->user()->isTailleur(), 403);
        $affectation = Affectation::where('atelier_id', $request->user()->atelier_id)->findOrFail($affectationId);
        // Libérer la mesure
        Mesure::where('id', $affectation->mesure_id)->update(['affecte' => false]);
        $affectation->delete();

        return response()->json(['data' => null, 'message' => 'Affectation supprimée']);
    }

    public function formulaireData(Request $request)
    {
        abort_if($request->user()->isTailleur(), 403);
        $atelierId = $this->atelierAutorise($request->user(), $request->query('atelierId'));

        $tailleurs = Utilisateur::where('atelier_id', $atelierId)
            ->where('role', 'TAILLEUR')
            ->where('actif', true)
            ->get()
            ->map(fn($t) => [
                'id' => $t->id,
                'prenom' => $t->prenom,
                'nom' => $t->nom,
                'email' => $t->email,
            ]);

        $clients = Client::where('atelier_id', $atelierId)
            ->with(['mesures' => fn($q) => $q->where('affecte', false)])
            ->get()
            ->filter(fn($c) => $c->mesures->isNotEmpty())
            ->map(fn($c) => [
                'id' => $c->id,
                'prenom' => $c->prenom,
                'nom' => $c->nom,
                'contact' => $c->contact,
                'mesures' => $c->mesures->map(fn($m) => [
                    'id' => $m->id,
                    'typeVetement' => $m->type_vetement,
                    'prix' => $m->prix,
                    'dateMesure' => $m->date_mesure,
                ]),
            ]);

        return response()->json([
            'data' => [
                'tailleurs' => $tailleurs,
                'clients' => $clients->values(),
            ],
            'message' => 'Données formulaire récupérées',
        ]);
    }

    private function format(Affectation $a): array
    {
        return [
            'id' => $a->id,
            'statut' => $a->statut,
            'prixTailleur' => $a->prix_tailleur,
            'dateCreation' => $a->date_creation,
            'dateEcheance' => $a->date_echeance,
            'dateDebutReelle' => $a->date_debut_reelle,
            'dateFinReelle' => $a->date_fin_reelle,
            'dateValidation' => $a->date_validation,
            'atelierId' => $a->atelier_id,
            'client' => $a->relationLoaded('client') && $a->client ? [
                'id' => $a->client->id,
                'nom' => $a->client->nom,
                'prenom' => $a->client->prenom,
                'contact' => $a->client->contact,
            ] : null,
            'mesure' => $a->relationLoaded('mesure') && $a->mesure ? [
                'id' => $a->mesure->id,
                'typeVetement' => $a->mesure->type_vetement,
                'modeleNom' => $a->mesure->modele_nom,
                'prix' => $a->mesure->prix,
                'sexe' => $a->mesure->sexe,
            ] : null,
            'tailleur' => $a->relationLoaded('tailleur') && $a->tailleur ? [
                'id' => $a->tailleur->id,
                'nom' => $a->tailleur->nom,
                'prenom' => $a->tailleur->prenom,
            ] : null,
        ];
    }
}
