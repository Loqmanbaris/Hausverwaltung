<?php

namespace App\Http\Controllers;

use App\Support\Ai\TextImprover;
use Illuminate\Http\Request;

/** „✨ KI“ an Textfeldern (03.12.2026): verbesserten Text zurückgeben. Gespeichert oder gesendet wird nichts. */
class AiTextController extends Controller
{
    public function improve(Request $request)
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:'.TextImprover::MAX], 'mode' => ['required', 'string']]);
        try {
            return response()->json(['text' => TextImprover::improve($data['text'], $data['mode'])]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'KI gerade nicht erreichbar. Bitte gleich noch einmal versuchen.'], 503);
        }
    }
}
