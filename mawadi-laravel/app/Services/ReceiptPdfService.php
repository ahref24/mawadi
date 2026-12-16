<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\NumberToWords;
use Illuminate\Support\Collection;
use TCPDF;

/**
 * Builds the collection receipt on 216 x 148 mm landscape stock, the
 * 620 x 420 pt size used by the legacy printcashier/printrecon scripts.
 *
 * Fields are placed at absolute millimetre coordinates instead of the
 * legacy spacer-table alignment, which drifted with renderer line-height
 * differences and pushed values off their printed positions.
 */
class ReceiptPdfService
{
    /**
     * Render the receipt for a payment. Payments sharing a receipt number
     * (multi-bill settlements) are printed as one receipt showing the
     * combined collected amount, as the legacy desk issued one receipt per
     * transaction.
     */
    public function render(Payment $payment): string
    {
        $group = $this->group($payment);
        $primary = $group->firstWhere('id', $payment->id) ?? $payment->loadMissing(['consumer', 'billing']);
        $total = round((float) $group->sum('amount'), 2);

        $receipt = $this->present($primary, $group, $total);

        $pdf = new TCPDF('L', 'mm', [216, 148], true, 'UTF-8', false);
        $pdf->SetCreator('Mawadi Water Billing');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetDefaultMonospacedFont('courier');
        $pdf->AddPage();

        $this->draw($pdf, $receipt);

        return $pdf->Output('collection-receipt.pdf', 'S');
    }

    /**
     * @param  Collection<int, Payment>  $group
     * @return array<string, string>
     */
    private function present(Payment $payment, Collection $group, float $total): array
    {
        $consumer = $payment->consumer;

        return [
            'account_no' => (string) ($payment->account_no ?: $consumer?->account_no ?: ''),
            'receipt_no' => (string) ($payment->receipt_no ?: $payment->id),
            'date' => ($payment->paid_at ?? now())->format('m/d/y'),
            'name' => (string) ($payment->client_name ?: $consumer?->name ?: ''),
            'address' => (string) ($consumer?->location ?? ''),
            'amount_words' => NumberToWords::convert($total),
            'amount_figures' => number_format($total, 2, '.', ''),
            'reference' => $this->reference($payment, $group),
            'tendered' => $payment->tendered_amount !== null
                ? number_format((float) $group->first()?->tendered_amount ?? (float) $payment->tendered_amount, 2, '.', '')
                : '',
            'change' => $payment->change_amount !== null
                ? number_format((float) $group->first()?->change_amount ?? (float) $payment->change_amount, 2, '.', '')
                : '',
            'collected_by' => (string) ($payment->collected_by ?? ''),
        ];
    }

    /**
     * Place every field at a fixed millimetre position on the 216 x 148 mm
     * page. Left margin is 12 mm, right edge 204 mm.
     *
     * @param  array<string, string>  $receipt
     */
    private function draw(TCPDF $pdf, array $receipt): void
    {
        $left = 12;
        $right = 204;
        $width = $right - $left;

        // Header
        $pdf->SetFont('helvetica', 'B', 15);
        $pdf->SetXY($left, 9);
        $pdf->Cell($width, 7, 'MABITAC WATER DISTRICT', 0, 1, 'C');

        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetXY($left, 16);
        $pdf->Cell($width, 5, 'BRGY. LIBIS NG NAYON MABITAC, LAGUNA', 0, 1, 'C');

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetXY($left, 22);
        $pdf->Cell($width, 6, 'COLLECTION RECEIPT', 0, 1, 'C');

        $pdf->Line($left, 30, $right, 30);

        // Account / receipt / date / reference rows
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, 34);
        $pdf->Cell(24, 5, 'Account No.');
        $pdf->SetXY(150, 34);
        $pdf->Cell(24, 5, 'Receipt No.');

        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->SetXY(36, 33);
        $pdf->Cell(100, 6, $receipt['account_no']);
        $pdf->SetXY(174, 33);
        $pdf->Cell(30, 6, $receipt['receipt_no'], 0, 1, 'R');

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, 42);
        $pdf->Cell(24, 5, 'Date');
        $pdf->SetXY(150, 42);
        $pdf->Cell(24, 5, 'Reference');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetXY(36, 41);
        $pdf->Cell(100, 6, $receipt['date']);
        $pdf->SetXY(150, 41);
        $pdf->MultiCell(54, 6, $receipt['reference'], 0, 'R');

        // Payer name and address (wrapped, width-bounded)
        $y = 52;

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, $y + 1);
        $pdf->Cell(16, 5, 'Name');

        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->SetXY(28, $y);
        $pdf->MultiCell(176, 7, $receipt['name'], 0, 'L');
        $y = max($y + 8, $pdf->GetY() + 1);

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, $y + 1);
        $pdf->Cell(16, 5, 'Address');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetXY(28, $y);
        $pdf->MultiCell(176, 6, $receipt['address'] !== '' ? $receipt['address'] : '—', 0, 'L');
        $y = max($y + 8, $pdf->GetY() + 2);

        // Amount in words
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, $y);
        $pdf->Cell(34, 5, 'Amount in words');

        $pdf->SetFont('helvetica', 'BI', 12);
        $pdf->SetXY($left, $y + 5);
        $pdf->MultiCell($width, 6, $receipt['amount_words'], 0, 'L');
        $y = max($y + 12, $pdf->GetY() + 2);

        $pdf->Line($left, $y, $right, $y);
        $y += 3;

        // Amount figures
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, $y + 2);
        $pdf->Cell(16, 5, 'Amount');

        $pdf->SetFont('helvetica', 'B', 17);
        $pdf->SetXY(28, $y);
        $pdf->Cell(80, 9, $receipt['amount_figures']);
        $y += 13;

        // Tendered / change / collector row
        $pdf->Line($left, $y, $right, $y);
        $y += 3;

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetXY($left, $y);
        $pdf->Cell(42, 5, 'Cash tendered');
        $pdf->SetXY(70, $y);
        $pdf->Cell(34, 5, 'Change');
        $pdf->SetXY(120, $y);
        $pdf->Cell(40, 5, 'Collected by');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetXY($left, $y + 5);
        $pdf->Cell(42, 6, $receipt['tendered'] !== '' ? $receipt['tendered'] : '—');
        $pdf->SetXY(70, $y + 5);
        $pdf->Cell(34, 6, $receipt['change'] !== '' ? $receipt['change'] : '—');
        $pdf->SetXY(120, $y + 5);
        $pdf->Cell(60, 6, $receipt['collected_by'] !== '' ? $receipt['collected_by'] : '—');

        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->SetXY($left, 138);
        $pdf->Cell($width, 4, 'Thank you. Please present this receipt at the counter for any inquiry.', 0, 1, 'C');
    }

    /**
     * @param  Collection<int, Payment>  $group
     */
    private function reference(Payment $payment, Collection $group): string
    {
        if ($payment->payment_status === Payment::STATUS_BILLING) {
            $months = $group
                ->map(fn (Payment $row) => $row->billing?->new_reading_date)
                ->filter()
                ->map(fn ($date) => $date->format('M-Y'))
                ->unique()
                ->values();

            return $months->isEmpty()
                ? 'BM '.now()->format('M-Y')
                : 'BM '.implode(', ', $months->all());
        }

        if ($payment->material_name === 'RE-CONNECTION') {
            return 'Reconnection';
        }

        if ($payment->payment_status === Payment::STATUS_REGISTRATION) {
            return 'Registration';
        }

        if ($payment->payment_status === Payment::STATUS_DEFERRED) {
            return $payment->material_name ?: 'Other Deferred Credit';
        }

        return $payment->material_name ?: 'Other Business Income';
    }

    /**
     * @return Collection<int, Payment>
     */
    private function group(Payment $payment): Collection
    {
        if (! $payment->receipt_no) {
            return collect([$payment->loadMissing(['consumer', 'billing'])]);
        }

        return Payment::query()
            ->with(['consumer', 'billing'])
            ->where('receipt_no', $payment->receipt_no)
            ->orderBy('id')
            ->get();
    }
}
