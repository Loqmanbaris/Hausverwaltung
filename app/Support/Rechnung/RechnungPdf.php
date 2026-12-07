<?php

namespace App\Support\Rechnung;

use App\Models\Invoice;
use App\Support\Pdf\PdfWriter;

/**
 * Rechnung als PDF im Aussehen der Excel-Vorlage „Rechnungen Vorlage 2026“ (Beispiel UAB Headex, RE013):
 * Schriftzug oben links in Schwarz und Petrol, Absender rechts, hellblaue Fläche, Tabelle Anzahl | Bezeichnung | Zeitraum |
 * Personen | a | Preis, darunter Zwischensumme, Steuer, Zusätzliche Kosten und Gesamtbetrag, Bankverbindung unten.
 * Wird direkt gezeichnet (nicht über HtmlPdf), damit das Bild genau der Vorlage entspricht.
 */
class RechnungPdf
{
    public const BG = '#eaf3fa';

    public const BLACK = '#000000';

    public const PETROL = '#31798c';

    public const NAVY = '#1f3b57';

    public const BLUE = '#1f4e79';

    public const LINK = '#1155cc';

    public const GRID = '#a6a6a6';

    private const X0 = 51.0;

    private const X1 = 530.0;

    /** Spaltengrenzen der Tabelle (Punkt) */
    public const COLS = [51.0, 98.0, 183.0, 324.0, 387.0, 442.0, 530.0];

    private const PAGE_END = 800.0;

    private PdfWriter $pdf;

    private float $pageTop = 57.0;

    /** @param  array{groups: array, net: int, vat: int, gross: int}  $sum */
    public static function render(Invoice $inv, array $sum): string
    {
        return (new self)->draw($inv, $sum);
    }

    /** Betrag in Cent als „3.100,00 €“. */
    public static function eur(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }

    /** Betrag mit Vorzeichen der Gutschrift, aber nie „-0,00 €“. */
    public static function signed(string $sign, int $cents): string
    {
        return ($cents !== 0 ? $sign : '').self::eur($cents);
    }

    /** Zahl ohne überflüssige Nachkommastellen: 31, 2,5 */
    public static function num(float|string|null $v, int $dec = 3): string
    {
        return rtrim(rtrim(number_format((float) $v, $dec, ',', '.'), '0'), ',');
    }

    /**
     * Aufteilung der Summen wie in der Vorlage: Zwischensumme = Positionen ohne Haken „Zusätzliche Kosten“ (netto),
     * je Steuersatz eine Zeile (Steuer aller Positionen, Satz je Position wählbar), „Zusätzliche Kosten“ = Positionen mit Haken (netto).
     *
     * @param  int  $extraNet  Netto der Positionen „Zusätzliche Kosten“ in Cent
     * @return array{sub: int, taxes: array<int, array{rate: float, vat: int}>, extra: int, gross: int}
     */
    public static function split(array $sum, int $extraNet = 0): array
    {
        $taxed = array_values(array_filter($sum['groups'], fn ($g) => $g['rate'] > 0));
        $taxes = $taxed === [] ? [['rate' => 0.0, 'vat' => 0]] : array_map(fn ($g) => ['rate' => (float) $g['rate'], 'vat' => (int) $g['vat']], $taxed);

        return ['sub' => $sum['net'] - $extraNet, 'taxes' => $taxes, 'extra' => $extraNet, 'gross' => $sum['gross']];
    }

    /** Netto der Positionen mit Haken „Zusätzliche Kosten“ in Cent. */
    public static function extraNet(Invoice $inv): int
    {
        return (int) $inv->lines->filter(fn ($l) => (bool) $l->extra)->sum(fn ($l) => $l->netCents());
    }

    private function draw(Invoice $inv, array $sum): string
    {
        $s = (array) ($inv->seller ?: Aussteller::snapshot());
        $s += ['brand' => Aussteller::DEFAULTS['inv_brand'], 'brand_sub' => Aussteller::DEFAULTS['inv_brand_sub'], 'bank_name' => '',
            'intro' => Aussteller::DEFAULTS['inv_intro'], 'thanks' => Aussteller::DEFAULTS['inv_thanks']];
        $b = (array) $inv->buyer;
        $credit = $inv->isCredit();
        $sign = $credit ? '-' : '';
        $this->pdf = new PdfWriter($inv->kindLabel().' '.($inv->number ?? 'Entwurf'));
        $this->pdf->addPage();
        $p = $this->pdf;

        // Kopf: Schriftzug links, Absender rechts
        $p->rect(self::X0, 57, 272, 39, self::BLACK);
        $p->rect(self::X0, 96, 272, 38, self::PETROL);
        $brand = trim((string) $s['brand']) !== '' ? (string) $s['brand'] : (string) ($s['name'] ?? '');
        $this->center(self::X0, 272, 82, $brand, 17, true, '#ffffff');
        $this->center(self::X0, 272, 121.5, (string) $s['brand_sub'], 16.5, true, '#ffffff');
        $right = [(string) ($s['name'] ?? ''), (string) ($s['street'] ?? ''), trim(($s['zip'] ?? '').' '.($s['city'] ?? ''))];
        foreach ($right as $i => $t) {
            $this->right(527, 72 + $i * 19.5, $t, 9.5);
        }
        if (! empty($s['email'])) {
            $w = $this->right(527, 130.5, (string) $s['email'], 9.5, false, self::LINK);
            $p->line(527 - $w, 132, 527, 132, 0.5, self::LINK);
        }

        // Empfänger links, Nummer und Datum rechts
        $addr = [(string) ($b['name'] ?? ''), (string) ($b['street'] ?? ''), trim(($b['zip'] ?? '').' '.($b['city'] ?? ''))];
        $country = trim((string) ($b['country'] ?? ''));
        if ($country !== '' && Berechnung::countryCode($country) !== 'DE') {
            $addr[] = $country;
        }
        if (! empty($b['vat_id'])) {
            $addr[] = 'USt-IdNr. '.$b['vat_id'];
        }
        $y = 168;
        foreach ($addr as $t) {
            $this->left(53, $y, $t, 9.5);
            $y += 19;
        }
        $offer = $inv->isOffer();
        $meta = [[$credit ? 'Gs-Nr.:' : ($offer ? 'Ang.-Nr.:' : 'Re-Nr.:'), $inv->number ?? 'Entwurf'], ['Datum:', $inv->issued_on?->format('d.m.Y') ?? date('d.m.Y')]];
        if ($offer && $inv->due_on) {
            $meta[] = ['Gültig bis:', $inv->due_on->format('d.m.Y')];
        }
        if ($inv->original_id) {
            $orig = Invoice::query()->find($inv->original_id);
            if ($orig?->number) {
                $meta[] = ['zu Re-Nr.:', (string) $orig->number];
            }
        }
        foreach ($meta as $i => [$label, $value]) {
            $this->left(388, 168 + $i * 19, $label, 9.5);
            $this->right(527, 168 + $i * 19, $value, 9.5, false, $inv->number === null && $i === 0 ? '#b42318' : '#111111');
        }

        // Einleitung, Text und Leistungszeitraum
        $y = max($y, 168 + count($meta) * 19) + 21;
        $intro = $credit ? 'Wir schreiben Ihnen den folgenden Betrag gut.' : (trim((string) $inv->intro) !== '' ? trim((string) $inv->intro) : ($offer ? 'Gerne bieten wir Ihnen die folgenden Leistungen an:' : trim((string) $s['intro'])));
        foreach ($this->wrap($intro, self::X1 - 53, 9) as $t) {
            $this->left(53, $y, $t, 9);
            $y += 13;
        }
        $hasPeriods = $inv->lines->contains(fn ($l) => $l->period_from !== null);
        $extra = [];
        if (! $hasPeriods && $inv->delivery_from) {
            $extra[] = 'Leistungszeitraum: '.$inv->delivery_from->format('d.m.Y').($inv->delivery_to && $inv->delivery_to != $inv->delivery_from ? ' bis '.$inv->delivery_to->format('d.m.Y') : '');
        }
        if ($inv->buyer_reference) {
            $extra[] = 'Ihre Referenz: '.$inv->buyer_reference;
        }
        foreach (preg_split('/\R/', trim((string) $inv->note)) ?: [] as $para) {
            if (trim($para) !== '') {
                $extra[] = trim($para);
            }
        }
        foreach ($extra as $para) {
            foreach ($this->wrap($para, self::X1 - 53, 9) as $t) {
                $this->left(53, $y, $t, 9);
                $y += 13;
            }
        }

        // Tabelle
        $y = max($y + 25, 307);
        $y = $this->tableHeader($y);
        $rows = $this->rows($inv, $sign);
        foreach ($rows as $r) {
            if ($y + $r['h'] > self::PAGE_END - 20) {
                $this->nextPage();
                $y = $this->tableHeader($this->pageTop + 10);
            }
            $this->row($y, $r);
            $y += $r['h'];
        }

        // Summen
        $t = self::split($sum, self::extraNet($inv));
        $lines = [['Zwischensumme', self::signed($sign, $t['sub'])]];
        foreach ($t['taxes'] as $tx) {
            $lines[] = ['Steuersatz  '.self::num($tx['rate'], 2).' %', self::signed($sign, $tx['vat'])];
        }
        $lines[] = ['Zusätzliche Kosten', self::signed($sign, $t['extra'])];
        $need = 34 + count($lines) * 19 + 8 + 30 + 60 + 40 + 60;
        if ($y + $need > self::PAGE_END) {
            $this->nextPage();
            $y = $this->pageTop + 10;
        }
        $y += 34;
        foreach ($lines as [$label, $value]) {
            $this->left(53, $y, $label, 10, false, self::BLUE);
            $this->right(527, $y, $value, 10, false, self::BLUE);
            $y += 19;
        }
        $y += 8;
        $p->line(self::X0, $y, self::X1, $y, 1.2, self::BLACK);
        $y += 15;
        $this->left(53, $y, $credit ? 'Gutschriftbetrag' : 'Gesamtbetrag', 10, false, self::BLUE);
        $this->right(527, $y, self::signed($sign, $t['gross']), 10, true, self::BLUE);

        // Hinweise (Steuerbefreiung, E-Rechnung) klein
        $y += 30;
        $notes = [];
        foreach ($sum['groups'] as $g) {
            if ($g['rate'] <= 0 && ! empty($g['exemption']) && ($s['tax_mode'] ?? 'regel') !== 'klein') {
                $notes[] = 'Positionen mit 0 % Umsatzsteuer: '.$g['exemption'].'.';
            }
        }
        if (($s['tax_mode'] ?? 'regel') === 'klein') {
            $notes[] = 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.';
        }
        if (! empty($s['note'])) {
            $notes[] = (string) $s['note'];
        }
        if ($inv->xml) {
            $notes[] = 'Die maßgebliche Rechnung ist die beigefügte E-Rechnung (XRechnung, XML).';
        }
        foreach ($notes as $n) {
            foreach ($this->wrap($n, self::X1 - 53, 8) as $line) {
                $this->left(53, $y, $line, 8, false, '#444444');
                $y += 11;
            }
        }
        $y += $notes === [] ? 6 : 12;

        // Zahlung und Dank
        if ($offer) {
            $this->left(53, $y, $inv->due_on ? 'Dieses Angebot gilt bis zum '.$inv->due_on->format('d.m.Y').'.' : 'Dieses Angebot ist freibleibend.', 9, false, self::BLUE);
            $y += 19;
        } elseif (! $credit) {
            $due = $inv->due_on;
            $pay = ($due === null || ($inv->issued_on !== null && $due <= $inv->issued_on)) ? 'Zahlbar sofort, rein netto.' : 'Zahlbar bis '.$due->format('d.m.Y').', rein netto.';
            $this->left(53, $y, $pay, 9, false, self::BLUE);
            $y += 19;
        }
        if (trim((string) $s['thanks']) !== '') {
            $this->left(53, $y, (string) $s['thanks'], 9, false, self::BLUE);
            $y += 19;
        }

        // Fuß: Kontoinhaber, Bank, IBAN, Steuernummer
        $y += 19;
        $foot = [(string) ($s['holder'] ?? $s['name'] ?? '')];
        if (trim((string) $s['bank_name']) !== '') {
            $foot[] = (string) $s['bank_name'];
        }
        $iban = trim(chunk_split((string) ($s['iban'] ?? ''), 4, ' '));
        $foot[] = 'IBAN: '.$iban.(! empty($s['bic']) ? '   BIC: '.$s['bic'] : '');
        foreach ($foot as $i => $line) {
            $this->left(53, $y, $line, 9, false, self::NAVY);
            if ($i < count($foot) - 1) {
                $y += 13.5;
            }
        }
        $tax = ! empty($s['vat_id']) ? 'USt-IdNr. '.$s['vat_id'] : (! empty($s['tax_number']) ? 'Ust.Nr. '.$s['tax_number'] : '');
        $this->right(527, $y, $tax, 9, false, self::NAVY);
        if (! empty($s['vat_id']) && ! empty($s['tax_number'])) {
            $this->right(527, $y - 13.5, 'Ust.Nr. '.$s['tax_number'], 9, false, self::NAVY);
        }
        $p->underlay(self::X0, $this->pageTop, self::X1 - self::X0, $y + 9 - $this->pageTop, self::BG);

        return $p->output();
    }

    private function nextPage(): void
    {
        $this->pdf->underlay(self::X0, $this->pageTop, self::X1 - self::X0, self::PAGE_END - $this->pageTop, self::BG);
        $this->pdf->addPage();
        $this->pageTop = 40.0;
    }

    private function tableHeader(float $y): float
    {
        $c = self::COLS;
        foreach (['Anzahl', 'Bezeichnung', 'Zeitraum', 'Personen', 'a', 'Preis'] as $i => $h) {
            $this->center($c[$i], $c[$i + 1] - $c[$i], $y + 13, $h, 9.5, true, self::NAVY);
        }

        return $y + 19;
    }

    /** @return array<int, array{h: float, cells: array<int, array<int, string>>}> */
    private function rows(Invoice $inv, string $sign): array
    {
        $c = self::COLS;
        $rows = [];
        foreach ($inv->lines as $l) {
            $name = $this->wrap((string) $l->name, $c[2] - $c[1] - 6, 9.5);
            $rows[] = ['cells' => [
                [self::num($l->quantity)], $name, [$l->periodText()], [$l->persons !== null && (float) $l->persons > 0 ? self::num($l->persons, 2) : ''],
                [$sign.number_format((float) $l->unit_net, 2, ',', '.').' €'], [self::signed($sign, $l->netCents())],
            ], 'h' => max(20, count($name) * 12 + 8)];
            if (trim((string) $l->detail) !== '') {
                $det = [];
                foreach (preg_split('/\R/', trim((string) $l->detail)) ?: [] as $part) {
                    array_push($det, ...$this->wrap(trim($part), $c[3] - $c[2] - 6, 9.5));
                }
                $rows[] = ['cells' => [[''], [''], $det, [''], [''], ['-   €']], 'h' => max(20, count($det) * 12 + 6)];
            }
        }
        while (count($rows) < 3) {
            $rows[] = ['cells' => [[''], [''], [''], [''], [''], ['-   €']], 'h' => 20];
        }

        return $rows;
    }

    private function row(float $y, array $r): void
    {
        $c = self::COLS;
        $p = $this->pdf;
        $p->rect($c[0], $y, $c[6] - $c[0], $r['h'], '#ffffff');
        foreach ($r['cells'] as $i => $lines) {
            $lines = array_values(array_filter($lines, fn ($t) => $t !== '')) ?: [''];
            $top = $y + ($r['h'] - count($lines) * 12) / 2 + 9.5;
            foreach ($lines as $k => $t) {
                $ty = $top + $k * 12;
                match ($i) {
                    1 => $this->left($c[1] + 4, $ty, $t, 9.5, false, self::NAVY),
                    4, 5 => $this->right($c[$i + 1] - 4, $ty, $t, 9.5, false, self::NAVY),
                    default => $this->center($c[$i], $c[$i + 1] - $c[$i], $ty, $t, 9.5, false, self::NAVY),
                };
            }
        }
        foreach ($c as $x) {
            $p->line($x, $y, $x, $y + $r['h'], 0.5, self::GRID);
        }
        $p->line($c[0], $y, $c[6], $y, 0.5, self::GRID);
        $p->line($c[0], $y + $r['h'], $c[6], $y + $r['h'], 0.5, self::GRID);
    }

    /** Zeilenumbruch nach Wörtern für die gegebene Breite. @return array<int, string> */
    private function wrap(string $text, float $width, float $size, bool $bold = false): array
    {
        $text = trim($text);
        if ($text === '') {
            return [''];
        }
        $out = [];
        $line = '';
        foreach (preg_split('/\s+/', $text) ?: [] as $word) {
            $try = $line === '' ? $word : $line.' '.$word;
            if ($line !== '' && PdfWriter::width(PdfWriter::encode($try), $size, $bold) > $width) {
                $out[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $out[] = $line;

        return $out;
    }

    private function left(float $x, float $y, string $t, float $size, bool $bold = false, string $color = '#111111'): void
    {
        $this->pdf->text($x, $y, PdfWriter::encode($t), $size, $bold, $color);
    }

    /** Rechtsbündig bis $x; gibt die Breite zurück. */
    private function right(float $x, float $y, string $t, float $size, bool $bold = false, string $color = '#111111'): float
    {
        $e = PdfWriter::encode($t);
        $w = PdfWriter::width($e, $size, $bold);
        $this->pdf->text($x - $w, $y, $e, $size, $bold, $color);

        return $w;
    }

    private function center(float $x, float $w, float $y, string $t, float $size, bool $bold = false, string $color = '#111111'): void
    {
        $e = PdfWriter::encode($t);
        $this->pdf->text($x + ($w - PdfWriter::width($e, $size, $bold)) / 2, $y, $e, $size, $bold, $color);
    }
}
