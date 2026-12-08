<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
use App\Models\OwnerBankAccount;
use App\Support\Finance\Monatsuebersicht;
use App\Support\Finance\SollPlan;
use App\Support\Rechnung\Zahlungen;
use Illuminate\Http\Request;

/** Buchhaltung → Übersicht: Einnahmen, Ausgaben und Saldo je Monat (Wunsch Inhaber 07.12.2026, wie bei LexOffice). */
class AccountingOverviewController extends Controller
{
    use ScopesOwners;

    public function index(Request $request)
    {
        $ownerIds = $this->visibleOwnerIds();
        $year = (int) $request->query('jahr', date('Y'));
        if ($year < 2000 || $year > (int) date('Y') + 1) {
            $year = (int) date('Y');
        }
        $accounts = OwnerBankAccount::query()->whereIn('owner_id', $ownerIds)->with('owner')->get();
        $accountId = (int) $request->query('konto');
        if (! $accounts->contains('id', $accountId)) {
            $accountId = 0;
        }

        // Offene Posten aus Rechnungen (nur Administratoren sehen Rechnungen)
        $openInvoices = $this->me()->isAdmin() ? Zahlungen::openInvoices() : collect();

        return view('accounting.overview', [
            'd' => Monatsuebersicht::build($ownerIds, $year, $accountId ?: null),
            'soll' => SollPlan::build($ownerIds, $year),
            'year' => $year, 'accounts' => $accounts, 'accountId' => $accountId,
            'openSum' => round((float) $openInvoices->sum(fn ($i) => $i->openAmount()), 2), 'openCount' => $openInvoices->count(),
            'isAdmin' => $this->me()->isAdmin(),
        ]);
    }
}
