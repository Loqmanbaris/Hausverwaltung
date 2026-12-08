<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fehlerprotokoll (Wunsch Inhaber 08.12.2026): Fehler, die auf der Seite oder im täglichen Lauf auftreten,
 * werden mitgeschrieben. Gleiche Fehler werden zusammengefasst (Spalte fingerprint) und gezählt.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('error_logs')) {
            return;
        }
        Schema::create('error_logs', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 40)->index();
            $table->string('status', 12)->default('offen')->index();   // offen | erledigt
            $table->unsignedInteger('count')->default(1);
            $table->string('summary', 300);                              // verständliche Beschreibung
            $table->string('class', 255);
            $table->text('message')->nullable();
            $table->string('file', 255)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('source', 20)->default('seite');            // seite | hintergrund
            $table->string('method', 10)->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('route', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_label')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('trace')->nullable();
            $table->string('note', 1000)->nullable();
            $table->timestamp('first_seen_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolved_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_logs');
    }
};
