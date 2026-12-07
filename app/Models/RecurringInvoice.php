<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Wiederkehrende Rechnung: Vorlage (Invoice Typ WV) und Rhythmus. Der tägliche Lauf legt fällige Rechnungen an. */
class RecurringInvoice extends Model
{
    public const INTERVALS = [1 => 'monatlich', 3 => 'vierteljährlich', 6 => 'halbjährlich', 12 => 'jährlich'];

    public const MODES = [
        'entwurf' => 'Als Entwurf anlegen (ich prüfe und schreibe fest)',
        'fest' => 'Festschreiben (Nummer vergeben)',
        'senden' => 'Festschreiben und per E-Mail senden',
    ];

    protected $fillable = ['name', 'template_id', 'interval_months', 'next_on', 'end_on', 'mode', 'active', 'last_invoice_id', 'last_on', 'last_message', 'created_by'];

    protected function casts(): array
    {
        return ['next_on' => 'date', 'end_on' => 'date', 'last_on' => 'date', 'active' => 'boolean'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'template_id');
    }

    public function lastInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'last_invoice_id');
    }

    public function intervalLabel(): string
    {
        return self::INTERVALS[(int) $this->interval_months] ?? 'alle '.$this->interval_months.' Monate';
    }
}
