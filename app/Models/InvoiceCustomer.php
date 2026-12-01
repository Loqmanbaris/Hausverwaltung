<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Gespeicherter Kunde für Rechnungen (Firma oder Person, z. B. Mieter einer Monteurwohnung). Kundennummer K1001 … */
class InvoiceCustomer extends Model
{
    protected $table = 'invoice_customers';

    protected $fillable = ['number', 'name', 'street', 'zip', 'city', 'country', 'email', 'phone', 'vat_id', 'business', 'note'];

    protected function casts(): array
    {
        return ['business' => 'boolean'];
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }

    /** Nächste freie Kundennummer: K1001, K1002 … */
    public static function nextNumber(): string
    {
        $max = 1000;
        foreach (self::query()->where('number', 'like', 'K%')->pluck('number') as $n) {
            if (preg_match('/^K(\d+)$/', (string) $n, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'K'.($max + 1);
    }

    /** Anschrift im Format der Rechnung (buyer). */
    public function toBuyer(): array
    {
        return [
            'name' => (string) $this->name, 'street' => (string) $this->street, 'zip' => (string) $this->zip, 'city' => (string) $this->city,
            'country' => (string) $this->country, 'email' => (string) $this->email, 'vat_id' => (string) $this->vat_id, 'business' => (bool) $this->business,
            'customer_no' => (string) $this->number,
        ];
    }
}
