<?php

namespace App\Models;

use App\Support\Rechnung\Berechnung;
use Illuminate\Database\Eloquent\Model;

/** Artikel für Rechnungen und Angebote (Artikelliste wie bei LexOffice). Preis netto. */
class Article extends Model
{
    protected $fillable = ['number', 'name', 'unit', 'unit_net', 'vat_rate', 'detail', 'active'];

    protected function casts(): array
    {
        return ['unit_net' => 'decimal:2', 'vat_rate' => 'decimal:2', 'active' => 'boolean'];
    }

    public function unitLabel(): string
    {
        return Berechnung::UNITS[$this->unit] ?? $this->unit;
    }

    /** Nächste Artikelnummer A001, A002 … */
    public static function nextNumber(): string
    {
        $max = 0;
        foreach (self::query()->where('number', 'like', 'A%')->pluck('number') as $n) {
            if (preg_match('/^A(\d+)$/', (string) $n, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('A%03d', $max + 1);
    }
}
