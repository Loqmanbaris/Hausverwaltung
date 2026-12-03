<?php

use App\Models\ReceivedEmail;
use App\Support\Mail\MailTriage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// „Sortiert“ wie im Portal (Wunsch Inhaber 03.12.2026): Gruppe je E-Mail, vorhandene E-Mails gleich einordnen.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('received_emails', function (Blueprint $table) {
            if (! Schema::hasColumn('received_emails', 'triage')) {
                $table->string('triage', 20)->nullable()->after('archived');
            }
            if (! Schema::hasColumn('received_emails', 'triage_manual')) {
                $table->boolean('triage_manual')->default(false)->after('archived');
            }
        });
        ReceivedEmail::query()->whereNull('triage')->select(['id', 'subject', 'body', 'from_address', 'attachments'])
            ->chunkById(200, function ($mails) {
                foreach ($mails as $m) {
                    ReceivedEmail::query()->whereKey($m->id)->update(['triage' => MailTriage::classify($m)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('received_emails', function (Blueprint $table) {
            foreach (['triage', 'triage_manual'] as $c) {
                if (Schema::hasColumn('received_emails', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
