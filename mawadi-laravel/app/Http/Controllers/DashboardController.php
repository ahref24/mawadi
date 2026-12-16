<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Payment;
use App\Models\Receivable;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $statusCounts = Billing::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Dashboard', [
            'stats' => [
                'consumers' => Consumer::count(),
                'active_consumers' => Consumer::active()->count(),
                'open_cycles' => (int) ($statusCounts[Billing::STATUS_OPEN] ?? 0),
                'for_cashier' => (int) ($statusCounts[Billing::STATUS_FOR_CASHIER] ?? 0),
                'paid_cycles' => (int) ($statusCounts[Billing::STATUS_PAID] ?? 0),
                'collected' => (float) Payment::sum('amount'),
                'receivables' => (float) Receivable::sum('amount'),
                'credits' => (float) DeferredCredit::sum('amount'),
            ],
            'statusBreakdown' => $statusCounts
                ->map(fn ($total, $status) => [
                    'status' => $status === '' ? 'UNSET' : $status,
                    'total' => (int) $total,
                ])
                ->values(),
            'zones' => Consumer::query()
                ->active()
                ->select('reader_id', DB::raw('COUNT(*) as total'))
                ->groupBy('reader_id')
                ->orderBy('reader_id')
                ->get()
                ->map(fn ($row) => [
                    'zone' => $row->reader_id ?: 'Unassigned',
                    'total' => (int) $row->total,
                ]),
            'recentPayments' => Payment::query()
                ->with('consumer:id,account_no,name')
                ->latest('paid_at')
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'account_no' => $payment->account_no,
                    'consumer' => $payment->consumer?->name,
                    'amount' => (float) $payment->amount,
                    'paid_at' => $payment->paid_at?->format('M d, Y H:i'),
                    'collected_by' => $payment->collected_by,
                ]),
        ]);
    }
}
