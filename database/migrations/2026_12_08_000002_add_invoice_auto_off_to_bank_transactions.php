<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Zahlungen automatisch Rechnungen zuordnen (Wunsch Inhaber 08.12.2026): Wird eine automatische Zuordnung
// zurückgenommen, merkt sich der Umsatz das und wird nicht noch einmal automatisch zugeordnet.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bank_transactions', 'invoice_auto_off')) {
            Schema::table('bank_transactions', function (Blueprint $table) {
                $table->boolean('invoice_auto_off')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bank_transactions', 'invoice_auto_off')) {
            Schema::table('bank_transactions', function (Blueprint $table) {
                $table->dropColumn('invoice_auto_off');
            });
        }
    }
};
