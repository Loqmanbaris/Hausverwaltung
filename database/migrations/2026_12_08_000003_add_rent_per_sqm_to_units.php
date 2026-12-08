<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Preis pro m² je Wohnung (Wunsch Inhaber 08.12.2026): für Leerstand und Mietverlust. Leer = allgemeiner Satz.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('units', 'rent_per_sqm')) {
            Schema::table('units', function (Blueprint $table) {
                $table->decimal('rent_per_sqm', 6, 2)->nullable()->after('area_sqm');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('units', 'rent_per_sqm')) {
            Schema::table('units', function (Blueprint $table) {
                $table->dropColumn('rent_per_sqm');
            });
        }
    }
};
