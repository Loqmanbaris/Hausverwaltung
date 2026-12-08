<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Fehlerprotokoll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Fehlerprotokoll: aufgetretene Fehler ansehen, weitergeben, als erledigt markieren (Wunsch Inhaber 08.12.2026). */
class FehlerprotokollController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('zeige'), ['offen', 'erledigt', 'alle'], true) ? $request->query('zeige') : 'offen';
        $q = trim((string) $request->query('q', ''));

        $rows = DB::table('error_logs')
            ->when($filter !== 'alle', fn ($w) => $w->where('status', $filter))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('summary', 'like', $like)->orWhere('message', 'like', $like)
                    ->orWhere('url', 'like', $like)->orWhere('user_label', 'like', $like)->orWhere('id', ctype_digit($q) ? (int) $q : 0));
            })
            ->orderByDesc('last_seen_at')
            ->simplePaginate(30)
            ->withQueryString();

        $counts = [
            'offen' => DB::table('error_logs')->where('status', 'offen')->count(),
            'erledigt' => DB::table('error_logs')->where('status', 'erledigt')->count(),
            'heute' => (int) DB::table('error_logs')->where('last_seen_at', '>=', now()->startOfDay())->count(),
        ];

        return view('fehlerprotokoll.index', ['rows' => $rows, 'filter' => $filter, 'q' => $q, 'counts' => $counts]);
    }

    public function show(int $id): View
    {
        $row = DB::table('error_logs')->where('id', $id)->first();
        abort_if($row === null, 404);

        return view('fehlerprotokoll.show', ['row' => $row, 'text' => Fehlerprotokoll::alsText($row)]);
    }

    public function erledigt(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $row = DB::table('error_logs')->where('id', $id)->first();
        abort_if($row === null, 404);
        DB::table('error_logs')->where('id', $id)->update([
            'status' => 'erledigt',
            'resolved_at' => now(),
            'resolved_by' => $request->user()->name,
            'note' => ($data['note'] ?? '') !== '' ? $data['note'] : $row->note,
        ]);
        Audit::log('error.resolved', 'Fehler Nr. '.$id.' als erledigt markiert: '.$row->summary);

        return redirect()->route('errors.index')->with('status', 'Fehler Nr. '.$id.' ist als erledigt markiert. Tritt er wieder auf, steht er wieder unter „Offen“.');
    }

    public function oeffnen(int $id): RedirectResponse
    {
        $row = DB::table('error_logs')->where('id', $id)->first();
        abort_if($row === null, 404);
        DB::table('error_logs')->where('id', $id)->update(['status' => 'offen', 'resolved_at' => null, 'resolved_by' => null]);
        Audit::log('error.reopened', 'Fehler Nr. '.$id.' wieder geöffnet');

        return redirect()->route('errors.show', $id)->with('status', 'Fehler Nr. '.$id.' ist wieder offen.');
    }

    /** Alle offenen auf einmal als erledigt markieren (z. B. nach einem Update). */
    public function alleErledigt(Request $request): RedirectResponse
    {
        $n = DB::table('error_logs')->where('status', 'offen')->update([
            'status' => 'erledigt', 'resolved_at' => now(), 'resolved_by' => $request->user()->name,
        ]);
        Audit::log('error.resolved_all', $n.' offene Fehler als erledigt markiert');

        return redirect()->route('errors.index')->with('status', $n.' Fehler als erledigt markiert.');
    }

    public function erledigteLoeschen(): RedirectResponse
    {
        $n = DB::table('error_logs')->where('status', 'erledigt')->delete();
        Audit::log('error.purged', $n.' erledigte Fehler aus dem Fehlerprotokoll gelöscht');

        return redirect()->route('errors.index', ['zeige' => 'erledigt'])->with('status', $n.' erledigte Einträge gelöscht.');
    }
}
