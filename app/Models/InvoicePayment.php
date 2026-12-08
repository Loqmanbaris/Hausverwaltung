<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Zahlung zu einer Rechnung: aus einem Kontoumsatz zugeordnet oder von Hand erfasst. */
class InvoicePayment extends Model
{
    public const SOURCES = ['bank' => 'Kontoumsatz', 'auto' => 'Kontoumsatz (automatisch)', 'hand' => 'von Hand'];

    protected $fillable = ['invoice_id', 'bank_transaction_id', 'paid_on', 'amount', 'source', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(BankTransaction::class, 'bank_transaction_id');
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }
}
