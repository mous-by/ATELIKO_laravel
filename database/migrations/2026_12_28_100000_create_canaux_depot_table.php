<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Canaux de dépôt pour payer l'abonnement, réglés par le SuperAdmin : numéro ou code marchand, code QR, actif ou non. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canaux_depot', function (Blueprint $table) {
            $table->id();
            $table->string('canal', 30)->unique();
            $table->string('type', 20)->default('numero'); // numero | marchand
            $table->string('valeur', 40)->nullable();
            $table->string('qr')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        // Les numéros utilisés jusqu'ici, tous actifs.
        foreach (['ORANGE_MONEY' => '74745669', 'WAVE' => '74745669', 'MOBICASH' => '67205736'] as $canal => $numero) {
            DB::table('canaux_depot')->insert([
                'canal' => $canal, 'type' => 'numero', 'valeur' => $numero, 'actif' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('canaux_depot');
    }
};
