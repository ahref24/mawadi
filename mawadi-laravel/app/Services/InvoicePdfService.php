<?php

namespace App\Services;

use App\Models\Billing;
use TCPDF;

/**
 * Builds the legacy-style Mawadi billing statement with TCPDF.
 *
 * The two-per-row sheet is printed on 226 x 356 mm paper and individual
 * reprints use the legacy 216 x 356 mm stock.
 */
class InvoicePdfService
{
    public function __construct(private readonly BillingCalculator $calculator) {}

    /**
     * @param  iterable<int, Billing>  $billings
     */
    public function render(iterable $billings, bool $batch = true): string
    {
        $width = $batch ? 226 : 216;
        $pdf = new TCPDF('P', 'mm', [$width, 356], true, 'UTF-8', false);
        $pdf->SetCreator('Mawadi Water Billing');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(true, 10);
        $pdf->SetDefaultMonospacedFont('courier');
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->AddPage();
        $pdf->resetColumns();
        $pdf->setEqualColumns(2, 100);
        $pdf->selectColumn();

        $rendered = 0;

        foreach ($billings as $billing) {
            // Write one statement at a time so TCPDF releases its parsed HTML
            // structures between bills; batching all markup into one string
            // exhausts memory on large print runs.
            $pdf->writeHTML(
                view('invoices.billing-statement', [
                    'bill' => $this->present($billing),
                    'batch' => $batch,
                ])->render(),
                true,
                false,
                false,
                false,
                '',
            );
            $rendered++;
        }

        if ($rendered === 0) {
            $pdf->writeHTML(
                '<p style="text-align:center;">No bills selected.</p>',
                true,
                false,
                false,
                false,
                '',
            );
        }

        $pdf->resetColumns();

        return $pdf->Output('billing-statement.pdf', 'S');
    }

    /**
     * @return array<string, string>
     */
    public function present(Billing $billing): array
    {
        $consumer = $billing->consumer;
        $calculation = $this->calculator->calculateStored($billing);
        $date = now()->format('m/d/y');

        return [
            'account_no' => (string) ($billing->account_no ?: $consumer?->account_no),
            'meter_no' => (string) ($consumer?->meter_id ?? ''),
            'date' => $date,
            'name' => (string) ($consumer?->name ?? ''),
            'type' => (string) ($consumer?->consumer_type ?? ''),
            'address' => (string) ($consumer?->location ?? ''),
            'due_date' => $billing->due_date?->format('F/d/Y') ?? '',
            'from_date' => $billing->prev_reading_date?->format('d-M-y') ?? '',
            'to_date' => $billing->new_reading_date?->format('d-M-y') ?? '',
            'prev_reading' => $this->number($billing->prev_reading),
            'present_reading' => $this->number($billing->new_reading),
            'used' => (string) (int) round((float) $billing->consume),
            'rate' => $this->number($calculation->rate),
            'sc_discount' => $this->number($calculation->scDiscount),
            'ft_discount' => $this->number($calculation->ftDiscount),
            'installment' => $this->number($calculation->installmentBalance),
            'extra_materials' => $this->number($calculation->extraMaterials),
            'arrears' => $this->number($calculation->arrears),
            'total_due' => $this->number($calculation->totalDue),
            'penalty' => $this->number($calculation->penalty),
            'total_after_due' => $this->number($calculation->totalAfterDue),
        ];
    }

    private function number(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
