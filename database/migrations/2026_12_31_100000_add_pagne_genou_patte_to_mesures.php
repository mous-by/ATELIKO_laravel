<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mesures', function (Blueprint $table) {
            $table->string('longueur_pagne', 30)->nullable()->after('longueur_fesse');  // robe
            $table->string('longueur_genou', 30)->nullable()->after('longueur_pagne');  // jupe
            $table->string('longueur_patte', 30)->nullable()->after('longueur_genou');  // homme
        });
    }

    public function down(): void
    {
        Schema::table('mesures', function (Blueprint $table) {
            $table->dropColumn(['longueur_pagne', 'longueur_genou', 'longueur_patte']);
        });
    }
};
