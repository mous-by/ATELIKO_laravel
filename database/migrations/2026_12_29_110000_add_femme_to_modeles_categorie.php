<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE modeles MODIFY categorie ENUM('ROBE','JUPE','HOMME','ENFANT','AUTRE','FEMME') NOT NULL DEFAULT 'AUTRE'");
    }

    public function down(): void
    {
        DB::table('modeles')->where('categorie', 'FEMME')->update(['categorie' => 'AUTRE']);
        DB::statement("ALTER TABLE modeles MODIFY categorie ENUM('ROBE','JUPE','HOMME','ENFANT','AUTRE') NOT NULL DEFAULT 'AUTRE'");
    }
};
