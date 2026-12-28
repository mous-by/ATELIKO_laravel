<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Utilisateur;

/** Règles d'accès communes au web et à l'API : chacun reste dans son atelier. */
trait ControleAcces
{
    /** Atelier demandé, ou celui de l'utilisateur. 403 si ce n'est pas le sien (sauf SuperAdmin). */
    protected function atelierAutorise(Utilisateur $user, ?string $atelierId = null): ?string
    {
        $atelierId = $atelierId ?: $user->atelier_id;
        abort_if(!$user->isSuperAdmin() && $atelierId !== $user->atelier_id, 403, 'Accès refusé à cet atelier');

        return $atelierId;
    }

    protected function exigerGestionUtilisateurs(Utilisateur $acteur): void
    {
        abort_unless($acteur->isSuperAdmin() || $acteur->isProprietaire(), 403, 'Accès réservé au propriétaire');
    }

    /** Le propriétaire gère son propre compte, ses secrétaires et ses tailleurs. Le SuperAdmin gère tout. */
    protected function utilisateurGerable(Utilisateur $acteur, string $id): Utilisateur
    {
        $this->exigerGestionUtilisateurs($acteur);

        if ($acteur->isSuperAdmin()) {
            return Utilisateur::findOrFail($id);
        }

        return Utilisateur::where('atelier_id', $acteur->atelier_id)
            ->where(fn ($q) => $q->whereIn('role', ['SECRETAIRE', 'TAILLEUR'])->orWhere('id', $acteur->id))
            ->findOrFail($id);
    }

    protected function soiMemeOuGerable(Utilisateur $acteur, string $id): Utilisateur
    {
        return $acteur->id === $id ? $acteur : $this->utilisateurGerable($acteur, $id);
    }

    protected function rolesDisponiblesPour(Utilisateur $acteur): array
    {
        return $acteur->isSuperAdmin()
            ? ['PROPRIETAIRE', 'SECRETAIRE', 'TAILLEUR']
            : ['TAILLEUR', 'SECRETAIRE'];
    }
}
