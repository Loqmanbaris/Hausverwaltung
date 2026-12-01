<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kunden für Rechnungen (Wunsch Inhaber 01.12.2026): Firmen oder Personen, die z. B. eine Monteurwohnung mieten.
// Kundennummer K1001, K1002 … Die Rechnung speichert die Anschrift weiter als Stand (buyer), customer_id ist nur die Verknüpfung.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoice_customers')) {
            Schema::create('invoice_customers', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->unique();
                $table->string('name', 190);
                $table->string('street', 190)->nullable();
                $table->string('zip', 10)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('country', 60)->nullable();
                $table->string('email', 190)->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('vat_id', 20)->nullable();
                $table->boolean('business')->default(false);
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index('name');
            });
        }
        if (! Schema::hasColumn('invoices', 'customer_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->after('owner_id')->constrained('invoice_customers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'customer_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropConstrainedForeignId('customer_id');
            });
        }
        Schema::dropIfExists('invoice_customers');
    }
};
