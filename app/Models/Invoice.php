<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Rechnung oder Gutschrift der Hausverwaltung (Paket 45). */
class Invoice extends Model
{
    public const STATUS = ['entwurf' => 'Entwurf', 'festgeschrieben' => 'Festgeschrieben', 'versendet' => 'Versendet', 'storniert' => 'Storniert'];

    /** Typen: 380 Rechnung, 381 Gutschrift, AN Angebot, WV Vorlage einer wiederkehrenden Rechnung */
    public const TYPE_OFFER = 'AN';

    public const TYPE_TEMPLATE = 'WV';

    /** Stand eines Angebots (Spalte status) */
    public const OFFER_STATUS = ['entwurf' => 'Entwurf', 'festgeschrieben' => 'Offen', 'versendet' => 'Versendet', 'angenommen' => 'Angenommen', 'abgelehnt' => 'Abgelehnt', 'abgerechnet' => 'In Rechnung gestellt'];

    protected $attributes = ['type' => '380', 'status' => 'entwurf', 'recipient_kind' => 'free', 'tax_mode' => 'regel'];

    protected $fillable = [
        'number', 'type', 'status', 'recipient_kind', 'tenant_id', 'owner_id', 'customer_id', 'buyer', 'seller', 'tax_mode', 'issued_on', 'due_on',
        'delivery_from', 'delivery_to', 'buyer_reference', 'intro', 'note', 'original_id', 'quote_id', 'net', 'vat', 'gross', 'xml', 'sent_on', 'paid_on', 'finalized_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'buyer' => 'array', 'seller' => 'array', 'issued_on' => 'date:Y-m-d', 'due_on' => 'date:Y-m-d', 'delivery_from' => 'date:Y-m-d',
            'delivery_to' => 'date:Y-m-d', 'sent_on' => 'date:Y-m-d', 'paid_on' => 'date:Y-m-d', 'finalized_at' => 'datetime',
            'net' => 'decimal:2', 'vat' => 'decimal:2', 'gross' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('pos')->orderBy('id');
    }

    /** Zahlungen (aus Kontoumsätzen oder von Hand), älteste zuerst. */
    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_on')->orderBy('id');
    }

    /** Kann bezahlt werden: festgeschriebene oder versendete Rechnung (keine Gutschrift, kein Entwurf, nicht storniert). */
    public function isPayable(): bool
    {
        return $this->type === '380' && $this->number !== null && in_array($this->status, ['festgeschrieben', 'versendet'], true);
    }

    /** Bezahlte Summe in Euro. */
    public function paidAmount(): float
    {
        try {
            $sum = $this->relationLoaded('payments') ? (float) $this->payments->sum('amount') : (float) $this->payments()->sum('amount');
        } catch (\Throwable) {
            $sum = $this->paid_on !== null ? (float) $this->gross : 0.0;   // vor der Migration
        }

        return round($sum, 2);
    }

    /** Offener Betrag in Euro (0 bei Entwürfen, Gutschriften und stornierten Rechnungen). */
    public function openAmount(): float
    {
        return $this->isPayable() ? max(0.0, round((float) $this->gross - $this->paidAmount(), 2)) : 0.0;
    }

    /** Zahlstatus: entwurf | gutschrift | storniert | bezahlt | teilbezahlt | ueberfaellig | offen */
    public function payState(?string $today = null): string
    {
        if ($this->isDraft()) {
            return 'entwurf';
        }
        if ($this->isCredit()) {
            return 'gutschrift';
        }
        if ($this->status === 'storniert') {
            return 'storniert';
        }
        $open = $this->openAmount();
        if ($open <= 0.004) {
            return 'bezahlt';
        }
        if ($this->paidAmount() > 0.004) {
            return 'teilbezahlt';
        }
        $today ??= date('Y-m-d');

        return $this->due_on !== null && $this->due_on->format('Y-m-d') < $today ? 'ueberfaellig' : 'offen';
    }

    public const PAY_STATES = [
        'entwurf' => 'Entwurf', 'gutschrift' => 'Gutschrift', 'storniert' => 'Storniert', 'bezahlt' => 'Bezahlt',
        'teilbezahlt' => 'Teilweise bezahlt', 'ueberfaellig' => 'Überfällig', 'offen' => 'Offen',
    ];

    public function payStateLabel(?string $today = null): string
    {
        return self::PAY_STATES[$this->payState($today)];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(InvoiceCustomer::class, 'customer_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function isOffer(): bool
    {
        return $this->type === self::TYPE_OFFER;
    }

    public function isTemplate(): bool
    {
        return $this->type === self::TYPE_TEMPLATE;
    }

    /** Angebot: gültig bis überschritten und noch nicht entschieden */
    public function offerExpired(?string $today = null): bool
    {
        return $this->isOffer() && in_array($this->status, ['festgeschrieben', 'versendet'], true) && $this->due_on !== null && $this->due_on->format('Y-m-d') < ($today ?? date('Y-m-d'));
    }

    public function isCredit(): bool
    {
        return $this->type === '381';
    }

    public function isDraft(): bool
    {
        return $this->status === 'entwurf';
    }

    public function kindLabel(): string
    {
        return match ($this->type) {
            '381' => 'Gutschrift',
            self::TYPE_OFFER => 'Angebot',
            self::TYPE_TEMPLATE => 'Vorlage',
            default => 'Rechnung',
        };
    }

    public function statusLabel(): string
    {
        return ($this->isOffer() ? self::OFFER_STATUS : self::STATUS)[$this->status] ?? $this->status;
    }
}
