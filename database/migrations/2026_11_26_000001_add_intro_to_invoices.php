<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Einleitungstext je Rechnung (Wunsch Inhaber 01.12.2026): vorbelegt aus den Rechnungsdaten, je Rechnung änderbar. Leer = Text aus den Rechnungsdaten.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('invoices', 'intro')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('intro', 500)->nullable()->after('buyer_reference');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'intro')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('intro');
            });
        }
    }
};
