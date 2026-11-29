<?php

namespace App\Services;

use App\Models\DebtInvoice;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan. Rentang tanggal memakai zona waktu koperasi lalu dikonversi ke UTC.
 * Transaksi VOID tidak dihitung ke omzet/laba.
 */
class ReportService
{
    public static function range(?string $from, ?string $to): array
    {
        $tz = coop_tz();
        $f = $from ? Carbon::parse($from, $tz)->startOfDay() : local_now()->startOfMonth();
        $t = $to ? Carbon::parse($to, $tz)->endOfDay() : local_now()->endOfDay();

        return [$f->copy()->utc(), $t->copy()->utc(), $f->toDateString(), $t->toDateString()];
    }

    public function sales(string $fromUtc, string $toUtc): array
    {
        $tx = Transaction::where('status', 'FINAL')->whereBetween('created_at', [$fromUtc, $toUtc]);
        $total = (int) (clone $tx)->sum('total_amount');
        $count = (clone $tx)->count();
        $byMethod = (clone $tx)->select('method', DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as n'))->groupBy('method')->get()
            ->mapWithKeys(fn ($r) => [$r->method => ['total' => (int) $r->total, 'count' => (int) $r->n]])->all();

        $items = TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', 'FINAL')->whereBetween('created_at', [$fromUtc, $toUtc]));
        $cogs = 0;
        $unknownCogs = 0;
        foreach ((clone $items)->get(['base_qty', 'hpp_snapshot', 'subtotal']) as $i) {
            if ($i->hpp_snapshot === null) {
                $unknownCogs += $i->subtotal;
            } else {
                $cogs += $i->hpp_snapshot * $i->base_qty;
            }
        }

        return [
            'revenue' => $total,
            'tx_count' => $count,
            'by_method' => $byMethod,
            'cogs' => $cogs,
            'gross_profit' => $total - $unknownCogs - $cogs, // penjualan tanpa HPP tidak dihitung ke laba
            'revenue_without_hpp' => $unknownCogs,
            'void_count' => Transaction::where('status', 'VOID')->whereBetween('voided_at', [$fromUtc, $toUtc])->count(),
        ];
    }

    public function topProducts(string $fromUtc, string $toUtc, int $limit = 10)
    {
        return TransactionItem::select('product_id', 'product_name', DB::raw('SUM(base_qty) as base_qty'), DB::raw('SUM(subtotal) as revenue'))
            ->whereHas('transaction', fn ($q) => $q->where('status', 'FINAL')->whereBetween('created_at', [$fromUtc, $toUtc]))
            ->groupBy('product_id', 'product_name')->orderByDesc('revenue')->limit($limit)->get();
    }

    public function lowStock()
    {
        return Product::where('status', 'active')->whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->get();
    }

    public function stockValue(): int
    {
        return (int) Product::where('status', 'active')->whereNotNull('hpp_reference')->sum(DB::raw('stock * hpp_reference'));
    }

    public function receivables(): array
    {
        $today = local_now()->toDateString();
        $open = DebtInvoice::where('status', 'OPEN')->where('remaining_amount', '>', 0);

        return [
            'total' => (int) (clone $open)->sum('remaining_amount'),
            'overdue' => (int) (clone $open)->whereDate('due_date', '<', $today)->sum('remaining_amount'),
            'residents' => (clone $open)->distinct('resident_id')->count('resident_id'),
        ];
    }

    public function shifts(string $fromUtc, string $toUtc)
    {
        return Shift::with('cashier')->whereBetween('opened_at', [$fromUtc, $toUtc])->orderByDesc('opened_at')->get();
    }
}
