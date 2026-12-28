<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** Canal sur lequel les ateliers paient leur abonnement. */
class CanalDepot extends Model
{
    public const LIBELLES = ['ORANGE_MONEY' => 'Orange Money', 'WAVE' => 'Wave', 'MOBICASH' => 'MobiCash'];

    public const TYPES = ['numero' => 'Numéro de téléphone', 'marchand' => 'Code marchand'];

    protected $table = 'canaux_depot';

    protected $fillable = ['canal', 'type', 'valeur', 'qr', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    /** Canaux montrés aux ateliers : actifs, avec une valeur ou un code QR. */
    public static function actifs(): Collection
    {
        return static::where('actif', true)->orderBy('id')->get()
            ->filter(fn ($c) => isset(self::LIBELLES[$c->canal]) && ($c->valeur || $c->qr))->values();
    }

    /** Règle de validation du mode de paiement choisi. */
    public static function regleMode(): string
    {
        return 'required|in:' . static::actifs()->pluck('canal')->implode(',');
    }

    public function getLibelleAttribute(): string
    {
        return self::LIBELLES[$this->canal] ?? $this->canal;
    }

    /** « 74 74 56 69 » pour un numéro ; un code marchand est affiché tel quel. */
    public function getValeurAfficheeAttribute(): string
    {
        return $this->type === 'numero' && preg_match('/^\d{8}$/', (string) $this->valeur)
            ? implode(' ', str_split($this->valeur, 2))
            : (string) $this->valeur;
    }

    public function getQrUrlAttribute(): ?string
    {
        return $this->qr ? Storage::disk('public')->url($this->qr) : null;
    }
}
