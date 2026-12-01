<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Rechnungsvorlage wie „UAB RE013“ (Wunsch Inhaber 01.12.2026): je Position Zeitraum, Personen und Zusatzzeile (z. B. Anschrift der Unterkunft).
// Preis = Anzahl × Personen × Einzelpreis. Personen leer = 1. „extra“: Position zählt unter „Zusätzliche Kosten“ (Steuersatz frei wählbar).
// Rechnungsnummern ab jetzt wie in der Vorlage: RE019, RE020 … (Fakturierung::nextNumber).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('invoice_lines', 'persons')) {
                $table->decimal('persons', 8, 2)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('invoice_lines', 'period_from')) {
                $table->date('period_from')->nullable()->after('unit_net');
            }
            if (! Schema::hasColumn('invoice_lines', 'period_to')) {
                $table->date('period_to')->nullable()->after('period_from');
            }
            if (! Schema::hasColumn('invoice_lines', 'detail')) {
                $table->string('detail', 300)->nullable()->after('period_to');
            }
            if (! Schema::hasColumn('invoice_lines', 'extra')) {
                $table->boolean('extra')->default(false)->after('detail');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            foreach (['persons', 'period_from', 'period_to', 'detail', 'extra'] as $c) {
                if (Schema::hasColumn('invoice_lines', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
