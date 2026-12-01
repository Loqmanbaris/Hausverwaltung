<?php

namespace App\Models;

use App\Support\Rechnung\Berechnung;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Position einer Rechnung (Paket 45). Preis = Menge × Personen × Einzelpreis (Personen leer = 1). */
class InvoiceLine extends Model
{
    protected $fillable = ['invoice_id', 'pos', 'name', 'quantity', 'persons', 'unit', 'unit_net', 'period_from', 'period_to', 'detail', 'extra', 'vat_rate', 'exemption'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'persons' => 'decimal:2', 'unit_net' => 'decimal:2', 'vat_rate' => 'decimal:2', 'period_from' => 'date:Y-m-d', 'period_to' => 'date:Y-m-d', 'extra' => 'boolean'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** Personen als Faktor, leer oder 0 = 1. */
    public function personFactor(): float
    {
        $p = (float) ($this->persons ?? 0);

        return $p > 0 ? $p : 1.0;
    }

    /** Nettobetrag der Position in Cent. */
    public function netCents(): int
    {
        return Berechnung::lineNet((float) $this->quantity, (float) $this->unit_net, $this->personFactor());
    }

    /** Zeitraum als Text, z. B. „01.07.2026-31.07.2026“. */
    public function periodText(): string
    {
        if ($this->period_from === null) {
            return '';
        }
        $from = $this->period_from->format('d.m.Y');

        return $this->period_to !== null && ! $this->period_to->equalTo($this->period_from) ? $from.'-'.$this->period_to->format('d.m.Y') : $from;
    }
}
