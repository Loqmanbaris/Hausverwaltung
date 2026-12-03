<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// E-Mail wie Outlook (Wunsch Inhaber 03.12.2026): Kennzeichnen 🚩 und Löschen in den Ordner „Gelöschte Elemente“.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('received_emails', function (Blueprint $table) {
            if (! Schema::hasColumn('received_emails', 'flagged_at')) {
                $table->timestamp('flagged_at')->nullable()->after('archived');
            }
            if (! Schema::hasColumn('received_emails', 'trashed_at')) {
                $table->timestamp('trashed_at')->nullable()->after('archived');
            }
        });
    }

    public function down(): void
    {
        Schema::table('received_emails', function (Blueprint $table) {
            foreach (['flagged_at', 'trashed_at'] as $c) {
                if (Schema::hasColumn('received_emails', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
