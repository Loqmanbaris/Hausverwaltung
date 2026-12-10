<?php

namespace App\Http\Controllers;

use App\Models\ReceivedEmail;
use App\Support\Ai\TextImprover;
use App\Support\Audit;
use Illuminate\Http\Request;

/** „✨ KI“ an Textfeldern (03.12.2026) und „✨ KI-Antwort“ im Posteingang (10.12.2026). Gespeichert oder gesendet wird nichts. */
class AiTextController extends Controller
{
    public function improve(Request $request)
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:'.TextImprover::MAX], 'mode' => ['required', 'string']]);

        return $this->answer(fn () => TextImprover::improve($data['text'], $data['mode']));
    }

    /** Antwortentwurf auf eine E-Mail aus dem Posteingang; optional mit Stichpunkten aus dem Textfeld. */
    public function draftReply(Request $request, int $id)
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:3000']]);
        $mail = ReceivedEmail::visibleTo($request->user())->findOrFail($id);

        return $this->answer(fn () => TextImprover::draftReply($mail, (string) ($data['notes'] ?? '')));
    }

    /** Schlüssel unter „E-Mail einrichten“ → „KI-Assistent“ speichern (nur Administrator) und gleich ausprobieren. */
    public function saveKey(Request $request)
    {
        $data = $request->validate(['ai_key' => ['nullable', 'string', 'max:300'], 'ai_key_clear' => ['nullable', 'in:1']]);
        if (! empty($data['ai_key_clear'])) {
            TextImprover::saveKey(null);
            Audit::log('ai.key', null, 'KI-Schlüssel entfernt');

            return redirect()->to(route('mail.settings').'#ki')->with('status', 'Der KI-Schlüssel wurde entfernt.');
        }
        $key = trim((string) ($data['ai_key'] ?? ''));
        if ($key === '') {
            return redirect()->to(route('mail.settings').'#ki')->withErrors(['ai_key' => 'Bitte den Schlüssel einfügen (beginnt mit „sk-ant-“).']);
        }
        if (! str_starts_with($key, 'sk-ant-')) {
            return redirect()->to(route('mail.settings').'#ki')->withErrors(['ai_key' => 'Das sieht nicht nach einem Anthropic-Schlüssel aus (beginnt mit „sk-ant-“).']);
        }
        TextImprover::saveKey($key);
        Audit::log('ai.key', null, 'KI-Schlüssel gespeichert');

        return redirect()->to(route('mail.settings').'#ki')->with('status', 'Der KI-Schlüssel ist gespeichert. Mit „KI prüfen“ siehst du, ob er funktioniert.');
    }

    /** Kurzer Probelauf mit dem gespeicherten Schlüssel. */
    public function test()
    {
        try {
            TextImprover::improve('Hallo, das ist ein kurtzer test.', 'korrigieren');

            return redirect()->to(route('mail.settings').'#ki')->with('status', 'Die KI funktioniert. Der Knopf „✨ KI“ erscheint jetzt an jedem Textfeld, „✨ KI-Antwort“ beim Antworten im Posteingang.');
        } catch (\Throwable $e) {
            if (! $e instanceof \RuntimeException) {
                report($e);
            }

            return redirect()->to(route('mail.settings').'#ki')->withErrors(['ai_key' => 'KI-Test fehlgeschlagen: '.($e instanceof \RuntimeException ? $e->getMessage() : 'keine Verbindung.')]);
        }
    }

    private function answer(callable $fn)
    {
        try {
            return response()->json(['text' => $fn()]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'KI gerade nicht erreichbar. Bitte gleich noch einmal versuchen.'], 503);
        }
    }
}
