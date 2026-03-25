<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeBillingPolicy extends Command
{
    /**
     * Enforce billing policy for a date window:
     * - no tax
     * - Nov-Feb paid
     * - March pending
     * - paid gateways limited to Cash(108)/GCash(112)
     */
    protected $signature = 'billing:normalize-policy
                            {--owner=8 : Owner user ID}
                            {--start=2025-11-01 : Start due_date (Y-m-d)}
                            {--end=2026-03-31 : End due_date (Y-m-d)}
                            {--march-start=2026-03-01 : March pending start (Y-m-d)}
                            {--march-end=2026-03-31 : March pending end (Y-m-d)}
                            {--force : Apply changes. Without this flag the command only previews counts.}';

    protected $description = 'Normalize billing data to no-tax, paid Nov-Feb, pending March, and Cash/GCash-only payments';

    public function handle(): int
    {
        $ownerId = (int) $this->option('owner');
        $start = (string) $this->option('start');
        $end = (string) $this->option('end');
        $marchStart = (string) $this->option('march-start');
        $marchEnd = (string) $this->option('march-end');
        $force = (bool) $this->option('force');

        $invoiceIds = DB::table('invoices')
            ->where('owner_user_id', $ownerId)
            ->whereBetween('due_date', [$start, $end])
            ->pluck('id');

        if ($invoiceIds->isEmpty()) {
            $this->warn('No invoices matched the selected window.');
            return self::SUCCESS;
        }

        $paidInvoiceIds = DB::table('invoices')
            ->whereIn('id', $invoiceIds)
            ->whereDate('due_date', '>=', $start)
            ->whereDate('due_date', '<', $marchStart)
            ->pluck('id');

        $marchInvoiceIds = DB::table('invoices')
            ->whereIn('id', $invoiceIds)
            ->whereBetween('due_date', [$marchStart, $marchEnd])
            ->pluck('id');

        $preview = [
            'window_invoice_count' => $invoiceIds->count(),
            'nov_feb_target_paid_count' => $paidInvoiceIds->count(),
            'march_target_pending_count' => $marchInvoiceIds->count(),
            'invoice_nonzero_tax_before' => DB::table('invoices')->whereIn('id', $invoiceIds)->where('tax_amount', '>', 0)->count(),
            'invoice_item_nonzero_tax_before' => DB::table('invoice_items')->whereIn('invoice_id', $invoiceIds)->where('tax_amount', '>', 0)->count(),
            'invalid_paid_gateway_before' => DB::table('orders')
                ->whereIn('invoice_id', $paidInvoiceIds)
                ->where('payment_status', 1)
                ->whereNotIn('gateway_id', [108, 112])
                ->count(),
        ];

        $this->table(['Metric', 'Value'], collect($preview)->map(fn ($v, $k) => [$k, (string) $v]));

        if (!$force) {
            $this->info('Preview only. Re-run with --force to apply updates.');
            return self::SUCCESS;
        }

        DB::beginTransaction();

        try {
            DB::table('invoices')
                ->whereIn('id', $invoiceIds)
                ->update([
                    'tax_amount' => 0,
                    'updated_at' => now(),
                ]);

            DB::table('invoice_items')
                ->whereIn('invoice_id', $invoiceIds)
                ->update([
                    'tax_amount' => 0,
                    'updated_at' => now(),
                ]);

            DB::table('invoices')
                ->whereIn('id', $paidInvoiceIds)
                ->update([
                    'status' => 1,
                    'updated_at' => now(),
                ]);

            DB::table('invoices')
                ->whereIn('id', $marchInvoiceIds)
                ->update([
                    'status' => 0,
                    'order_id' => null,
                    'updated_at' => now(),
                ]);

            // Normalize existing Nov-Feb orders to paid Cash/GCash only.
            DB::table('orders')
                ->whereIn('invoice_id', $paidInvoiceIds)
                ->update([
                    'payment_status' => 1,
                    'gateway_id' => DB::raw('CASE WHEN gateway_id = 112 THEN 112 ELSE 108 END'),
                    'gateway_currency' => 'PHP',
                    'conversion_rate' => 1,
                    'bank_name' => DB::raw('CASE WHEN gateway_id = 112 THEN "GCash" ELSE "Cash" END'),
                    'updated_at' => now(),
                ]);

            // Any March-side orders are marked pending and constrained to Cash/GCash.
            DB::table('orders')
                ->whereIn('invoice_id', $marchInvoiceIds)
                ->update([
                    'payment_status' => 0,
                    'gateway_id' => DB::raw('CASE WHEN gateway_id = 112 THEN 112 ELSE 108 END'),
                    'bank_name' => DB::raw('CASE WHEN gateway_id = 112 THEN "GCash" ELSE "Cash" END'),
                    'updated_at' => now(),
                ]);

            // Ensure every Nov-Feb invoice has an order and is linked to it.
            $existingOrderMap = DB::table('orders')
                ->whereIn('invoice_id', $paidInvoiceIds)
                ->pluck('id', 'invoice_id');

            foreach ($paidInvoiceIds as $invoiceId) {
                if (isset($existingOrderMap[$invoiceId])) {
                    DB::table('invoices')->where('id', $invoiceId)->update([
                        'order_id' => $existingOrderMap[$invoiceId],
                        'updated_at' => now(),
                    ]);
                    continue;
                }

                $invoice = DB::table('invoices')->where('id', $invoiceId)->first();
                if (!$invoice) {
                    continue;
                }

                $nextOrderId = ((int) DB::table('orders')->max('id')) + 1;
                $tenantUserId = DB::table('tenants')->where('id', $invoice->tenant_id)->value('user_id') ?? $ownerId;
                $paymentDate = date('Y-m-d H:i:s', strtotime($invoice->due_date . ' -2 days'));

                DB::table('orders')->insert([
                    'id' => $nextOrderId,
                    'payment_id' => 'PAY' . strtoupper(substr(md5($invoiceId . $nextOrderId), 0, 10)),
                    'transaction_id' => null,
                    'user_id' => $tenantUserId,
                    'invoice_id' => $invoiceId,
                    'amount' => $invoice->amount,
                    'tax_amount' => null,
                    'tax_percentage' => null,
                    'system_currency' => 'PHP',
                    'gateway_id' => 108,
                    'gateway_currency' => 'PHP',
                    'conversion_rate' => 1,
                    'subtotal' => $invoice->amount,
                    'total' => $invoice->amount,
                    'transaction_amount' => $invoice->amount,
                    'payment_status' => 1,
                    'bank_id' => null,
                    'bank_name' => 'Cash',
                    'bank_account_number' => null,
                    'deposit_by' => null,
                    'deposit_slip_id' => null,
                    'reference_id' => null,
                    'created_at' => $paymentDate,
                    'updated_at' => $paymentDate,
                    'deleted_at' => null,
                ]);

                DB::table('invoices')->where('id', $invoiceId)->update([
                    'order_id' => $nextOrderId,
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Normalization failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info('Billing policy normalization applied successfully.');
        return self::SUCCESS;
    }
}
