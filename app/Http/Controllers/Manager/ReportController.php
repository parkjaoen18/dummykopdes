<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DebtInvoice;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Resident;
use App\Models\StockAdjustment;
use App\Models\Transaction;
use App\Models\VoidRequest;
use App\Models\WaReminder;
use App\Services\AuditService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public const TYPES = [
        'sales' => 'Penjualan', 'profit' => 'Laba kotor', 'top' => 'Barang terlaris', 'stock' => 'Stok',
        'purchases' => 'Barang masuk', 'adjustments' => 'Penyesuaian stok', 'debts' => 'Utang warga',
        'debt_payments' => 'Pembayaran utang', 'voids' => 'Void', 'wa' => 'Pengingat WA',
    ];

    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $type = $request->query('type', 'sales');
        abort_unless(isset(self::TYPES[$type]), 404);
        if (in_array($type, ['profit'], true)) {
            Gate::authorize('report.view_profit');
        }
        [$fromUtc, $toUtc, $from, $to] = ReportService::range($request->query('from'), $request->query('to'));
        $data = $this->build($type, $fromUtc, $toUtc);

        return view('manager.reports', [
            'type' => $type, 'types' => self::TYPES, 'from' => $from, 'to' => $to,
            'headers' => $data['headers'], 'rows' => $data['rows'], 'summary' => $data['summary'],
            'updated' => local_now(),
        ]);
    }

    /** Laporan stok saja untuk Admin (permission report.view_stock). */
    public function stock(Request $request)
    {
        $data = $this->build('stock', now()->subDay(), now());

        return view('manager.reports', [
            'type' => 'stock', 'types' => ['stock' => 'Stok'], 'from' => null, 'to' => null,
            'headers' => $data['headers'], 'rows' => $data['rows'], 'summary' => $data['summary'], 'updated' => local_now(),
            'stockOnly' => true,
        ]);
    }

    public function export(Request $request)
    {
        $type = $request->query('type', 'sales');
        abort_unless(isset(self::TYPES[$type]), 404);
        if ($this->user()->role === 'admin') {
            abort_unless($type === 'stock', 403); // Admin: ekspor terbatas laporan stok
        }
        if ($type === 'profit') {
            Gate::authorize('report.view_profit');
        }
        [$fromUtc, $toUtc, $from, $to] = ReportService::range($request->query('from'), $request->query('to'));
        $data = $this->build($type, $fromUtc, $toUtc);
        AuditService::log('report.export', null, null, ['type' => $type, 'from' => $from, 'to' => $to, 'rows' => count($data['rows'])], null, null, 'Report', $type);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $data['headers']);
            foreach ($data['rows'] as $row) {
                fputcsv($out, array_map(fn ($c) => $this->csvSafe($c), $row));
            }
            fclose($out);
        }, "kopdes-laporan-$type-$from-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah formula injection di Excel. */
    private function csvSafe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;
    }

    /** @return array{headers:array,rows:array,summary:array} NIK selalu tersamar (D-14). */
    private function build(string $type, $fromUtc, $toUtc): array
    {
        $rows = [];
        $summary = [];
        switch ($type) {
            case 'sales':
                $h = ['Nota', 'Waktu', 'Kasir', 'Metode', 'Status', 'Total'];
                foreach (Transaction::whereBetween('created_at', [$fromUtc, $toUtc])->orderBy('created_at')->get() as $t) {
                    $rows[] = [$t->receipt_number, fmt_dt($t->created_at), $t->cashier_name, Transaction::METHOD_LABEL[$t->method] ?? $t->method, $t->status, (int) $t->total_amount];
                }
                $s = $this->reports->sales($fromUtc, $toUtc);
                $summary = ['Omzet (tanpa void)' => rupiah($s['revenue']), 'Jumlah transaksi' => $s['tx_count'], 'Void' => $s['void_count']];
                break;
            case 'profit':
                $h = ['Produk', 'Qty dasar', 'Penjualan', 'HPP (snapshot)', 'Laba kotor', 'Catatan'];
                $items = \App\Models\TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', 'FINAL')->whereBetween('created_at', [$fromUtc, $toUtc]))->get();
                foreach ($items->groupBy('product_name') as $name => $g) {
                    $missing = $g->whereNull('hpp_snapshot')->count() > 0;
                    $cogs = $g->sum(fn ($i) => ($i->hpp_snapshot ?? 0) * $i->base_qty);
                    $rev = (int) $g->sum('subtotal');
                    $rows[] = [$name, (int) $g->sum('base_qty'), $rev, $missing ? '-' : (int) $cogs, $missing ? '-' : $rev - (int) $cogs, $missing ? 'HPP_MISSING' : ''];
                }
                $s = $this->reports->sales($fromUtc, $toUtc);
                $summary = ['Omzet' => rupiah($s['revenue']), 'HPP' => rupiah($s['cogs']), 'Laba kotor' => rupiah($s['gross_profit']), 'Penjualan tanpa HPP (tidak dihitung ke laba)' => rupiah($s['revenue_without_hpp'])];
                break;
            case 'top':
                $h = ['Produk', 'Qty dasar', 'Omzet'];
                foreach ($this->reports->topProducts($fromUtc, $toUtc, 50) as $p) {
                    $rows[] = [$p->product_name, (int) $p->base_qty, (int) $p->revenue];
                }
                break;
            case 'stock':
                $canHpp = Gate::allows('product.view_hpp');
                $h = ['Produk', 'Satuan dasar', 'Stok', 'Minimum', 'Status'] + ($canHpp ? [5 => 'HPP acuan'] : []);
                foreach (Product::where('status', 'active')->orderBy('name')->get() as $p) {
                    $row = [$p->name, $p->base_unit, (int) $p->stock, (int) $p->min_stock, $p->isLowStock() ? 'KRITIS' : 'Aman'];
                    if ($canHpp) {
                        $row[] = $p->hpp_reference ?? '-';
                    }
                    $rows[] = $row;
                }
                $summary = ['Item kritis' => $this->reports->lowStock()->count()] + ($canHpp ? ['Nilai stok (HPP acuan)' => rupiah($this->reports->stockValue())] : []);
                break;
            case 'purchases':
                $h = ['Tanggal', 'Supplier', 'Produk', 'Qty', 'Satuan', 'Qty dasar', 'Total beli', 'HPP/dasar'];
                foreach (Purchase::with('items.product')->whereBetween('created_at', [$fromUtc, $toUtc])->get() as $p) {
                    foreach ($p->items as $i) {
                        $rows[] = [fmt_day($p->purchase_date), $p->supplier_name, $i->product->name, $i->qty, $i->unit_name, $i->base_qty, (int) $i->total_buy_amount, (int) $i->hpp_per_base];
                    }
                }
                break;
            case 'adjustments':
                $h = ['Waktu', 'Produk', 'Jenis', 'Selisih', 'Status', 'Alasan'];
                foreach (StockAdjustment::with('product')->whereBetween('created_at', [$fromUtc, $toUtc])->get() as $a) {
                    $rows[] = [fmt_dt($a->created_at), $a->product->name, StockAdjustment::TYPES[$a->type] ?? $a->type, (int) $a->delta, $a->status, $a->reason];
                }
                break;
            case 'debts':
                $h = ['Warga', 'NIK (tersamar)', 'Limit', 'Sisa utang', 'Jatuh tempo terdekat', 'Status'];
                foreach (Resident::orderByDesc('outstanding_amount_cache')->get() as $r) {
                    $due = DebtInvoice::where('resident_id', $r->id)->where('status', 'OPEN')->min('due_date');
                    $rows[] = [$r->name, $r->maskedNik(), (int) $r->limit_amount, (int) $r->outstanding_amount_cache, $due ? fmt_day($due) : '-', $r->status];
                }
                $rc = $this->reports->receivables();
                $summary = ['Total piutang' => rupiah($rc['total']), 'Lewat jatuh tempo' => rupiah($rc['overdue']), 'Warga berutang' => $rc['residents']];
                break;
            case 'debt_payments':
                $h = ['Bukti', 'Waktu', 'Warga', 'Kasir', 'Metode', 'Nominal', 'Sisa setelah bayar'];
                foreach (DebtPayment::with('resident', 'cashier')->whereBetween('created_at', [$fromUtc, $toUtc])->get() as $p) {
                    $rows[] = [$p->receipt_number, fmt_dt($p->created_at), $p->resident->name, $p->cashier->name, $p->method, (int) $p->amount, (int) $p->remaining_after];
                }
                break;
            case 'voids':
                $h = ['Waktu', 'Nota', 'Pemohon', 'Alasan', 'Status', 'Settlement'];
                foreach (VoidRequest::with('transaction', 'requester')->whereBetween('created_at', [$fromUtc, $toUtc])->get() as $v) {
                    $rows[] = [fmt_dt($v->created_at), $v->transaction->receipt_number, $v->requester->name, $v->reason, $v->status, $v->transaction->settlement_status];
                }
                break;
            default: // wa
                $h = ['Dijadwalkan', 'Warga', 'Jenis', 'Status', 'Error'];
                foreach (WaReminder::with('resident')->whereBetween('scheduled_at', [$fromUtc, $toUtc])->get() as $w) {
                    $rows[] = [fmt_dt($w->scheduled_at), $w->resident->name, $w->schedule_type, $w->status, $w->error_code ?? ''];
                }
        }

        return ['headers' => array_values($h), 'rows' => $rows, 'summary' => $summary];
    }
}
