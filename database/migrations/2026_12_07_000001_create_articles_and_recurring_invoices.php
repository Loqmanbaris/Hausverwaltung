<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Artikelliste, Angebote und wiederkehrende Rechnungen (wie bei LexOffice, Wunsch Inhaber 07.12.2026).
 * Angebote (Typ „AN“) und Vorlagen wiederkehrender Rechnungen (Typ „WV“) liegen in der Tabelle invoices.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles')) {
            Schema::create('articles', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable();
                $table->string('name', 300);
                $table->string('unit', 4)->default('C62');
                $table->decimal('unit_net', 12, 2)->default(0);
                $table->decimal('vat_rate', 5, 2)->default(19);
                $table->string('detail', 300)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->index(['active', 'name']);
            });
        }
        if (! Schema::hasColumn('invoices', 'quote_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->unsignedBigInteger('quote_id')->nullable()->after('original_id');   // Rechnung aus diesem Angebot
            });
        }
        if (! Schema::hasTable('recurring_invoices')) {
            Schema::create('recurring_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('name', 190);
                $table->foreignId('template_id')->constrained('invoices')->cascadeOnDelete();   // Vorlage (Typ WV)
                $table->unsignedTinyInteger('interval_months')->default(1);                       // 1 monatlich, 3 vierteljährlich, 6, 12
                $table->date('next_on');
                $table->date('end_on')->nullable();
                $table->string('mode', 12)->default('entwurf');                                   // entwurf | fest | senden
                $table->boolean('active')->default(true);
                $table->unsignedBigInteger('last_invoice_id')->nullable();
                $table->date('last_on')->nullable();
                $table->string('last_message', 300)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['active', 'next_on']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_invoices');
        if (Schema::hasColumn('invoices', 'quote_id')) {
            Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('quote_id'));
        }
        Schema::dropIfExists('articles');
    }
};
