<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AtelierController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $ateliers = $user->isSuperAdmin() ? Atelier::all() : Atelier::whereKey($user->atelier_id)->get();

        return response()->json($ateliers->map(fn($a) => $this->format($a)));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $request->validate(['nom' => 'required|string']);

        $atelier = Atelier::create([
            'id' => Str::uuid(),
            'nom' => $request->nom,
            'adresse' => $request->adresse,
            'telephone' => $request->telephone,
            'email' => $request->email,
        ]);

        return response()->json($this->format($atelier), 201);
    }

    public function show(Request $request, $id)
    {
        $this->atelierAutorise($request->user(), $id);
        return response()->json($this->format(Atelier::findOrFail($id)));
    }

    public function update(Request $request, $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $atelier = Atelier::findOrFail($id);
        $atelier->update($request->only(['nom', 'adresse', 'telephone', 'email']));
        return response()->json($this->format($atelier));
    }

    public function destroy(Request $request, $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $atelier = Atelier::findOrFail($id);
        abort_if($atelier->utilisateurs()->exists() || $atelier->clients()->exists(), 422, 'Atelier utilisé');
        $atelier->delete();
        return response()->noContent();
    }

    private function format(Atelier $a): array
    {
        return [
            'id' => $a->id,
            'nom' => $a->nom,
            'adresse' => $a->adresse,
            'telephone' => $a->telephone,
            'email' => $a->email,
            'dateCreation' => $a->date_creation,
        ];
    }
}
