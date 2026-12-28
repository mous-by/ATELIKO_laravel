<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Utilisateur extends Authenticatable
{
    use HasApiTokens, HasUuids, Notifiable;

    protected $table = 'utilisateurs';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'prenom', 'nom', 'email', 'telephone', 'mot_de_passe',
        'role', 'actif', 'photo_path', 'atelier_id',
    ];

    protected $hidden = ['mot_de_passe', 'remember_token'];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
        );
    }

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'utilisateur_permissions', 'utilisateur_id', 'permission_id');
    }

    public function affectations()
    {
        return $this->hasMany(Affectation::class, 'tailleur_id');
    }

    public function notifications_ateliko()
    {
        return $this->hasMany(NotificationAteliko::class, 'recipient_id');
    }

    public function hasPermission(string $code): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->permissions->contains('code', $code);
    }

    /** Donne les permissions de départ correspondant au rôle. */
    public function assignerPermissionsParDefaut(): void
    {
        $codes = match ($this->role) {
            'TAILLEUR' => ['AFFECTATION_VOIR', 'AFFECTATION_MODIFIER', 'CLIENT_VOIR', 'MODELE_VOIR', 'RENDEZ_VOUS_VOIR'],
            'SECRETAIRE' => [
                'CLIENT_CREER', 'CLIENT_MODIFIER', 'CLIENT_VOIR', 'CLIENT_SUPPRIMER',
                'AFFECTATION_CREER', 'AFFECTATION_MODIFIER', 'AFFECTATION_VOIR', 'AFFECTATION_SUPPRIMER',
                'RENDEZ_VOUS_CREER', 'RENDEZ_VOUS_MODIFIER', 'RENDEZ_VOUS_VOIR', 'RENDEZ_VOUS_SUPPRIMER',
                'MODELE_CREER', 'MODELE_MODIFIER', 'MODELE_VOIR',
                'PAIEMENT_CREER', 'PAIEMENT_VOIR',
                'RAPPORT_VOIR',
            ],
            default => null, // PROPRIETAIRE et SUPERADMIN : tout
        };

        $this->permissions()->sync(
            Permission::when($codes, fn ($q) => $q->whereIn('code', $codes))->pluck('id')
        );
    }

    /** La colonne email est obligatoire et unique : adresse interne pour les comptes sans email. */
    public static function emailGenere(string $telephone): string
    {
        $digits = preg_replace('/\D+/', '', $telephone) ?: Str::random(8);

        return 'user-' . $digits . '-' . Str::lower(Str::random(6)) . '@ateliko.local';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPERADMIN';
    }

    public function isProprietaire(): bool
    {
        return $this->role === 'PROPRIETAIRE';
    }

    public function isSecretaire(): bool
    {
        return $this->role === 'SECRETAIRE';
    }

    public function isTailleur(): bool
    {
        return $this->role === 'TAILLEUR';
    }
}
