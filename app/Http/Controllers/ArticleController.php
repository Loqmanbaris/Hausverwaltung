<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Rechnung\Berechnung;
use Illuminate\Http\Request;

/** Artikelliste für Rechnungen und Angebote (wie bei LexOffice). Nur Administratoren. */
class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim(mb_substr((string) $request->query('suche', ''), 0, 60));
        $articles = Article::query()->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('number', 'like', '%'.$q.'%')))
            ->orderByDesc('active')->orderBy('name')->get();
        $edit = Article::query()->find((int) $request->query('bearbeiten'));

        return view('invoices.articles', ['articles' => $articles, 'edit' => $edit, 'q' => $q, 'next' => Article::nextNumber()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $a = Article::query()->create($data + ['number' => Article::nextNumber(), 'active' => true]);
        Audit::log('article.created', $a, 'Artikel '.$a->number.' '.$a->name.' angelegt');

        return redirect()->route('articles.index')->with('status', 'Artikel '.$a->number.' „'.$a->name.'“ angelegt.');
    }

    public function update(Request $request, Article $article)
    {
        $data = $this->validated($request);
        $data['active'] = $request->boolean('active', true);
        $article->update($data);
        Audit::log('article.updated', $article, 'Artikel '.$article->number.' '.$article->name.' geändert');

        return redirect()->route('articles.index')->with('status', 'Artikel '.$article->number.' gespeichert.');
    }

    /** Artikel löschen. Rechnungen behalten ihre Positionen, denn sie speichern Name und Preis selbst. */
    public function destroy(Article $article)
    {
        Audit::log('article.deleted', $article, 'Artikel '.$article->number.' '.$article->name.' gelöscht');
        $article->delete();

        return redirect()->route('articles.index')->with('status', 'Artikel gelöscht.');
    }

    /** @return array{name: string, unit: string, unit_net: string, vat_rate: int, detail: ?string} */
    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:300'],
            'unit' => ['required', 'in:'.implode(',', array_keys(Berechnung::UNITS))],
            'price' => ['required', 'string', 'max:20'],
            'rate' => ['required', 'in:'.implode(',', Berechnung::RATES)],
            'detail' => ['nullable', 'string', 'max:300'],
        ], ['name.required' => 'Bitte eine Bezeichnung eingeben.', 'price.required' => 'Bitte einen Preis eingeben.']);
        $price = Money::parse($d['price']);
        if ($price === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['price' => 'Bitte einen gültigen Preis eingeben, z. B. 45,00.']);
        }

        return ['name' => trim($d['name']), 'unit' => $d['unit'], 'unit_net' => $price, 'vat_rate' => (int) $d['rate'], 'detail' => trim((string) ($d['detail'] ?? '')) ?: null];
    }
}
