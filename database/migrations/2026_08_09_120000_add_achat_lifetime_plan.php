<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Plan "ACHAT" (licence à vie) : duree_mois = 0 => date_fin NULL à l'activation,
 * atelier jamais bloqué. Attribué par le SuperAdmin uniquement (masqué du self-service client).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!DB::table('abonnement_plan')->where('code', 'ACHAT')->exists()) {
            DB::table('abonnement_plan')->insert([
                'code'       => 'ACHAT',
                'libelle'    => 'Licence achetée (à vie)',
                'duree_mois' => 0,
                'prix'       => 0,
                'devise'     => 'XOF',
                'actif'      => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('abonnement_plan')->where('code', 'ACHAT')->delete();
    }
};
