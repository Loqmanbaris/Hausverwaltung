<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Zahlungen zu Rechnungen (Wunsch Inhaber 03.12.2026, Arbeitsablauf wie bei LexOffice):
// Ein Kontoumsatz kann einer oder mehreren Rechnungen zugeordnet werden, eine Rechnung kann in Teilen bezahlt werden.
// Rechnung gilt als bezahlt, wenn die Summe der Zahlungen den Bruttobetrag erreicht (paid_on = Tag der letzten Zahlung).
// Bisher von Hand als bezahlt markierte Rechnungen bekommen eine Zahlung „von Hand“ über den ganzen Betrag.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoice_payments')) {
            Schema::create('invoice_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
                $table->foreignId('bank_transaction_id')->nullable()->index();   // leer = von Hand erfasst (bar, Verrechnung …)
                $table->date('paid_on');
                $table->decimal('amount', 12, 2);
                $table->string('source', 10)->default('bank');                    // bank | hand
                $table->string('note', 190)->nullable();
                $table->foreignId('created_by')->nullable();
                $table->timestamps();
                $table->index(['invoice_id', 'paid_on']);
            });

            $now = now();
            foreach (DB::table('invoices')->where('type', '380')->whereNotNull('paid_on')->whereNotNull('number')->get(['id', 'paid_on', 'gross']) as $inv) {
                DB::table('invoice_payments')->insert([
                    'invoice_id' => $inv->id, 'bank_transaction_id' => null, 'paid_on' => $inv->paid_on, 'amount' => $inv->gross,
                    'source' => 'hand', 'note' => 'Als bezahlt markiert (vor der Zahlungszuordnung)', 'created_by' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
    }
};
