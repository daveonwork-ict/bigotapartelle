<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * TestTransactionDataSeeder
 *
 * Generates a realistic dataset for testing: monthly billing cycles,
 * invoices (rent + utilities), payments, support tickets, and maintenance
 * requests for 10 tenants from November 2025 through March 2026.
 *
 * Run with: php artisan db:seed --class=TestTransactionDataSeeder
 */
class TestTransactionDataSeeder extends Seeder
{
    // ── ID counters (start after current DB max) ──────────────────────────
    private int $invoiceId     = 6;
    private int $invoiceItemId = 6;
    private int $orderId       = 9;
    private int $ticketId      = 5;
    private int $replyId       = 5;
    private int $mreqId        = 7;

    // ── Common constants ──────────────────────────────────────────────────
    private int $ownerUserId = 8;

    // Invoice type IDs (owner 8)
    private int $typeElec  = 3;  // Utility Invoice (Electricity)
    private int $typeRent  = 4;  // Rent Invoice
    private int $typeWater = 5;  // Utility Invoice (Water)

    // Gateway IDs (owner 8)
    private int $gwBank  = 107;
    private int $gwCash  = 108;
    private int $gwGcash = 112;

    // Ticket topic IDs (owner 8)
    private int $topicMaintenance = 2;
    private int $topicUtilities   = 3;
    private int $topicRequests    = 4;
    private int $topicSafety      = 5;

    // Maintenance issue IDs (owner 8)
    private int $issueElectrical = 2;
    private int $issuePlumbing   = 3;
    private int $issueHvac       = 4;
    private int $issueStructural = 5;
    private int $issueCommon     = 6;
    private int $issueSafety     = 7;

    // Invoice/Order collection
    private array $invoices     = [];
    private array $invoiceItems = [];
    private array $orders       = [];
    // Map: invoiceId → orderId (for updating invoice.order_id after insert)
    private array $invoiceOrderMap = [];

    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $this->buildBillingData();
        $this->insertBillingData();
        $this->updateInvoiceOrderIds();
        $this->seedTickets();
        $this->seedMaintenanceRequests();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('TestTransactionDataSeeder: Done!');
        $this->command->info("  Invoices inserted:    " . count($this->invoices));
        $this->command->info("  Invoice items:        " . count($this->invoiceItems));
        $this->command->info("  Orders inserted:      " . count($this->orders));
    }

    // =========================================================================
    //  BILLING DATA BUILDER
    // =========================================================================
    private function buildBillingData(): void
    {
        /**
         * Tenants active in Nov 2025–Mar 2026 (owner_user_id = 8)
         * Fields: id, user_id, unit_id, prop_id, rent, due_day, lease_start, lease_end
         */
        $tenants = [
            ['id'=>28, 'user_id'=>37, 'unit_id'=>12, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-08-05', 'end'=>null],
            ['id'=>29, 'user_id'=>38, 'unit_id'=>21, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2024-11-18', 'end'=>'2028-12-12'],
            ['id'=>31, 'user_id'=>40, 'unit_id'=>13, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2024-10-13', 'end'=>'2026-11-21'],
            ['id'=>34, 'user_id'=>43, 'unit_id'=>17, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2023-09-08', 'end'=>'2025-12-13'],
            ['id'=>35, 'user_id'=>44, 'unit_id'=>18, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-09-26', 'end'=>'2026-03-28'],
            ['id'=>36, 'user_id'=>45, 'unit_id'=>29, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-03-01', 'end'=>'2026-02-14'],
            ['id'=>40, 'user_id'=>49, 'unit_id'=>23, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-10-21', 'end'=>'2026-01-21'],
            ['id'=>41, 'user_id'=>50, 'unit_id'=>26, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-01-16', 'end'=>'2026-02-20'],
            ['id'=>43, 'user_id'=>52, 'unit_id'=>20, 'prop_id'=>3, 'rent'=>6500, 'due'=>12, 'start'=>'2025-11-07', 'end'=>'2026-01-17'],
            ['id'=>46, 'user_id'=>55, 'unit_id'=>7,  'prop_id'=>4, 'rent'=>6500, 'due'=>12, 'start'=>'2025-10-01', 'end'=>'2026-10-01'],
        ];

        /**
         * Billing months: November 2025 → March 2026
         */
        $months = [
            ['num'=>11, 'name'=>'November', 'year'=>2025],
            ['num'=>12, 'name'=>'December', 'year'=>2025],
            ['num'=>1,  'name'=>'January',  'year'=>2026],
            ['num'=>2,  'name'=>'February', 'year'=>2026],
            ['num'=>3,  'name'=>'March',    'year'=>2026],
        ];

        /**
         * Rent payment plan per tenant per month-key (year_month).
         * Value: [invoice_status (0=pending,1=paid,2=overdue), gateway_id or null]
         *
         * INVOICE_STATUS_PENDING = 0 | PAID = 1 | OVER_DUE = 2
         * ORDER_PAYMENT_STATUS_PENDING = 0 | PAID = 1
         */
        $rentPlan = [
            28 => [
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [1, $this->gwBank],
                '2026_2'  => [1, $this->gwCash],
                '2026_3'  => [0, null],
            ],
            29 => [
                '2025_11' => [1, $this->gwGcash],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [1, $this->gwCash],
                '2026_2'  => [2, null],
                '2026_3'  => [0, null],
            ],
            31 => [
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [1, $this->gwBank],
                '2026_1'  => [1, $this->gwCash],
                '2026_2'  => [1, $this->gwGcash],
                '2026_3'  => [0, null],
            ],
            34 => [ // lease ends Dec 13, 2025 – only 2 billing months
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [2, null], // never paid before lease ended
            ],
            35 => [
                '2025_11' => [1, $this->gwBank],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [1, $this->gwCash],
                '2026_2'  => [1, $this->gwBank],
                '2026_3'  => [0, null],
            ],
            36 => [ // lease ends Feb 14, 2026 (Feb due=12 is before end)
                '2025_11' => [1, $this->gwGcash],
                '2025_12' => [1, $this->gwCash],
                '2026_1'  => [1, $this->gwCash],
                '2026_2'  => [2, null], // defaulted at end of lease
            ],
            40 => [ // lease ends Jan 21, 2026
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [2, null], // left without paying Jan
            ],
            41 => [ // lease ends Feb 20, 2026
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [1, $this->gwBank],
                '2026_1'  => [1, $this->gwGcash],
                '2026_2'  => [2, null], // overdue at end
            ],
            43 => [ // lease ends Jan 17, 2026
                '2025_11' => [1, $this->gwCash],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [2, null], // vacated without paying
            ],
            46 => [
                '2025_11' => [1, $this->gwBank],
                '2025_12' => [1, $this->gwGcash],
                '2026_1'  => [1, $this->gwBank],
                '2026_2'  => [1, $this->gwCash],
                '2026_3'  => [0, null],
            ],
        ];

        /**
         * Electricity billing plan: [tenant_id][month_key] => amount (PHP)
         * Only months where electric bill was issued.
         */
        $elecPlan = [
            28 => ['2025_11'=>1800, '2025_12'=>2100, '2026_1'=>1950, '2026_2'=>1800, '2026_3'=>2000],
            29 => ['2025_11'=>2200, '2025_12'=>2400, '2026_1'=>1900],
            31 => ['2025_11'=>1750, '2025_12'=>1900, '2026_1'=>1800, '2026_2'=>1750],
            34 => ['2025_11'=>2000],
            35 => ['2025_11'=>1600, '2025_12'=>1700, '2026_1'=>1550],
            36 => ['2025_11'=>1850, '2025_12'=>2000, '2026_1'=>1900],
            40 => ['2025_11'=>1700, '2025_12'=>1800],
            41 => ['2025_11'=>1900, '2025_12'=>2100, '2026_2'=>1950],
            43 => ['2025_11'=>1650, '2025_12'=>1700],
            46 => ['2025_11'=>2100, '2025_12'=>2300, '2026_1'=>2000, '2026_2'=>1950],
        ];

        // Electricity payment status (same keys)
        $elecStatus = [
            28 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>1, '2026_2'=>1, '2026_3'=>0],
            29 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>2],
            31 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>1, '2026_2'=>0],
            34 => ['2025_11'=>1],
            35 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>0],
            36 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>2],
            40 => ['2025_11'=>1, '2025_12'=>2],
            41 => ['2025_11'=>1, '2025_12'=>1, '2026_2'=>0],
            43 => ['2025_11'=>1, '2025_12'=>2],
            46 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>1, '2026_2'=>0],
        ];

        /**
         * Water billing plan: [tenant_id][month_key] => amount (PHP)
         */
        $waterPlan = [
            28 => ['2025_11'=>350, '2025_12'=>400, '2026_1'=>375, '2026_2'=>360],
            29 => ['2025_12'=>450, '2026_1'=>480],
            31 => ['2025_11'=>380, '2026_2'=>420],
            35 => ['2025_11'=>340, '2025_12'=>380],
            41 => ['2025_12'=>395, '2026_1'=>410],
            46 => ['2025_11'=>500, '2025_12'=>550, '2026_1'=>480, '2026_2'=>520],
        ];

        $waterStatus = [
            28 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>1, '2026_2'=>0],
            29 => ['2025_12'=>1, '2026_1'=>0],
            31 => ['2025_11'=>1, '2026_2'=>0],
            35 => ['2025_11'=>1, '2025_12'=>0],
            41 => ['2025_12'=>1, '2026_1'=>0],
            46 => ['2025_11'=>1, '2025_12'=>1, '2026_1'=>1, '2026_2'=>0],
        ];

        // ── Build invoices ────────────────────────────────────────────────
        foreach ($tenants as $t) {
            $tid    = $t['id'];
            $uid    = $t['user_id'];
            $unitId = $t['unit_id'];
            $propId = $t['prop_id'];
            $rent   = $t['rent'];
            $dueDay = min($t['due'], 28);
            $leaseEnd = $t['end'] ? Carbon::parse($t['end']) : null;

            foreach ($months as $m) {
                $mkey = $m['year'] . '_' . $m['num'];
                $dueDate = Carbon::create($m['year'], $m['num'], $dueDay);

                // Skip months after lease ended
                if ($leaseEnd && $leaseEnd->lt(Carbon::create($m['year'], $m['num'], 1))) {
                    continue;
                }

                // Issue timestamp: 1st of month (slightly varied)
                $issuedAt = Carbon::create($m['year'], $m['num'], 1, 8, 0, 0)->toDateTimeString();

                // ── Rent Invoice ──────────────────────────────────────────
                if (isset($rentPlan[$tid][$mkey])) {
                    [$invStatus, $gateway] = $rentPlan[$tid][$mkey];
                    $this->addInvoice(
                        $tid, $uid, $unitId, $propId, $rent, $this->typeRent,
                        $m['name'], $m['year'], $dueDate->toDateString(),
                        "Monthly rent for {$m['name']} {$m['year']}",
                        $invStatus, $gateway, $issuedAt,
                        $m['year'] . '-' . str_pad($m['num'], 2, '0', STR_PAD_LEFT) . '-01'
                    );
                }

                // ── Electricity Invoice ───────────────────────────────────
                if (isset($elecPlan[$tid][$mkey])) {
                    $elecAmt    = $elecPlan[$tid][$mkey];
                    $elecSt     = $elecStatus[$tid][$mkey] ?? 0;
                    $elecGw     = ($elecSt === 1) ? ($rentPlan[$tid][$mkey][1] ?? $this->gwCash) : null;
                    $elecIssued = Carbon::create($m['year'], $m['num'], 5, 9, 0, 0)->toDateTimeString();
                    $elecDue    = $dueDate->copy()->addDays(5)->toDateString();

                    $this->addInvoice(
                        $tid, $uid, $unitId, $propId, $elecAmt, $this->typeElec,
                        $m['name'], $m['year'], $elecDue,
                        "Electricity charge for {$m['name']} {$m['year']}",
                        $elecSt, $elecGw, $elecIssued,
                        $m['year'] . '-' . str_pad($m['num'], 2, '0', STR_PAD_LEFT) . '-05'
                    );
                }

                // ── Water Invoice ─────────────────────────────────────────
                if (isset($waterPlan[$tid][$mkey])) {
                    $waterAmt    = $waterPlan[$tid][$mkey];
                    $waterSt     = $waterStatus[$tid][$mkey] ?? 0;
                    $waterGw     = ($waterSt === 1) ? ($rentPlan[$tid][$mkey][1] ?? $this->gwCash) : null;
                    $waterIssued = Carbon::create($m['year'], $m['num'], 8, 9, 30, 0)->toDateTimeString();
                    $waterDue    = $dueDate->copy()->addDays(7)->toDateString();

                    $this->addInvoice(
                        $tid, $uid, $unitId, $propId, $waterAmt, $this->typeWater,
                        $m['name'], $m['year'], $waterDue,
                        "Water charge for {$m['name']} {$m['year']}",
                        $waterSt, $waterGw, $waterIssued,
                        $m['year'] . '-' . str_pad($m['num'], 2, '0', STR_PAD_LEFT) . '-08'
                    );
                }
            }
        }
    }

    /**
     * Create one invoice (+item, optionally +order) and append to arrays.
     */
    private function addInvoice(
        int    $tenantId,
        int    $userId,
        int    $unitId,
        int    $propId,
        float  $amount,
        int    $typeId,
        string $monthName,
        int    $year,
        string $dueDate,
        string $description,
        int    $status,
        ?int   $gateway,
        string $createdAt,
        string $paymentDateBase
    ): void {
        // Billing dataset rule: no tax on generated invoices.
        $taxAmt = 0;

        // Billing dataset rule:
        // - Nov 2025 to Feb 2026: paid
        // - March 2026: pending
        $isMarch2026 = ($year === 2026 && strtolower($monthName) === 'march');
        $status = $isMarch2026 ? INVOICE_STATUS_PENDING : INVOICE_STATUS_PAID;

        // Payment method rule: only Cash or GCash for paid invoices.
        if ($status === INVOICE_STATUS_PAID) {
            $gateway = ($gateway === $this->gwGcash) ? $this->gwGcash : $this->gwCash;
        } else {
            $gateway = null;
        }

        $invId  = $this->invoiceId++;
        $invNo  = 'INV-' . str_pad($invId, 8, '0', STR_PAD_LEFT);

        $this->invoices[] = [
            'id'                           => $invId,
            'tenant_id'                    => $tenantId,
            'owner_user_id'                => $this->ownerUserId,
            'invoice_recurring_setting_id' => null,
            'property_id'                  => $propId,
            'property_unit_id'             => $unitId,
            'order_id'                     => null,       // updated after order insert
            'name'                         => 'INV',
            'invoice_no'                   => $invNo,
            'month'                        => $monthName,
            'due_date'                     => $dueDate,
            'amount'                       => $amount,
            'tax_amount'                   => $taxAmt,
            'late_fee'                     => 0,
            'status'                       => $status,
            'created_at'                   => $createdAt,
            'updated_at'                   => $createdAt,
            'deleted_at'                   => null,
        ];

        $this->invoiceItems[] = [
            'id'              => $this->invoiceItemId++,
            'invoice_id'      => $invId,
            'invoice_type_id' => $typeId,
            'amount'          => $amount,
            'tax_amount'      => $taxAmt,
            'description'     => $description,
            'created_at'      => $createdAt,
            'updated_at'      => $createdAt,
            'deleted_at'      => null,
        ];

        // Create order/payment record for paid invoices
        if ($status === 1 && $gateway !== null) {
            $ordId   = $this->orderId++;
            $payDate = Carbon::parse($paymentDateBase)->addDays(rand(8, 10))->toDateTimeString();

            $this->orders[] = [
                'id'                  => $ordId,
                'payment_id'          => 'PAY' . strtoupper(substr(md5($invId . $tenantId), 0, 10)),
                'transaction_id'      => null,
                'user_id'             => $userId,
                'invoice_id'          => $invId,
                'amount'              => $amount,
                'tax_amount'          => null,
                'tax_percentage'      => null,
                'system_currency'     => 'PHP',
                'gateway_id'          => $gateway,
                'gateway_currency'    => 'PHP',
                'conversion_rate'     => 1,
                'subtotal'            => $amount,
                'total'               => $amount,
                'transaction_amount'  => $amount,
                'payment_status'      => 1,
                'bank_id'             => null,
                'bank_name'           => $this->gatewayName($gateway),
                'bank_account_number' => null,
                'deposit_by'          => null,
                'deposit_slip_id'     => null,
                'reference_id'        => null,
                'created_at'          => $payDate,
                'updated_at'          => $payDate,
                'deleted_at'          => null,
            ];

            // Map invoice → order so we can update invoice.order_id later
            $this->invoiceOrderMap[$invId] = $ordId;
        }
    }

    private function gatewayName(int $gwId): string
    {
        return match ($gwId) {
            $this->gwBank  => 'Bank Transfer',
            $this->gwCash  => 'Cash',
            $this->gwGcash => 'GCash',
            default        => 'Cash',
        };
    }

    private function insertBillingData(): void
    {
        foreach (array_chunk($this->invoices, 50) as $chunk) {
            DB::table('invoices')->insert($chunk);
        }
        foreach (array_chunk($this->invoiceItems, 50) as $chunk) {
            DB::table('invoice_items')->insert($chunk);
        }
        foreach (array_chunk($this->orders, 50) as $chunk) {
            DB::table('orders')->insert($chunk);
        }
    }

    /** Link each paid invoice to its order after both are inserted */
    private function updateInvoiceOrderIds(): void
    {
        foreach ($this->invoiceOrderMap as $invId => $ordId) {
            DB::table('invoices')->where('id', $invId)->update(['order_id' => $ordId]);
        }
    }

    // =========================================================================
    //  SUPPORT TICKETS
    // =========================================================================
    private function seedTickets(): void
    {
        $tickets = [
            // ── T28 (user 37, unit 12, prop 3) ── Plumbing – Nov 2025 CLOSED ──
            [
                'id'           => $this->ticketId,
                'user_id'      => 37,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 12,
                'title'        => 'Leaking faucet in bathroom',
                'details'      => 'The bathroom faucet has been dripping constantly for 3 days. It is wasting water and creating noise at night. Please send maintenance.',
                'topic_id'     => $this->topicMaintenance,
                'status'       => 3, // CLOSE
                'ticket_no'    => str_pad($this->ticketId, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2025-11-05 10:30:00',
                'updated_at'   => '2025-11-10 14:00:00',
                'deleted_at'   => null,
            ],
            // ── T29 (user 38, unit 21, prop 3) ── Utilities – Dec 2025 RESOLVED ──
            [
                'id'           => $this->ticketId + 1,
                'user_id'      => 38,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 21,
                'title'        => 'December electricity bill seems too high',
                'details'      => 'My electricity bill for December jumped significantly compared to previous months. I was away for two weeks and left minimal appliances running. Please review the meter reading.',
                'topic_id'     => $this->topicUtilities,
                'status'       => 5, // RESOLVED
                'ticket_no'    => str_pad($this->ticketId + 1, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2025-12-15 09:15:00',
                'updated_at'   => '2025-12-20 11:00:00',
                'deleted_at'   => null,
            ],
            // ── T31 (user 40, unit 13, prop 3) ── Maintenance – Jan 2026 RESOLVED ──
            [
                'id'           => $this->ticketId + 2,
                'user_id'      => 40,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 13,
                'title'        => 'Air conditioning unit not cooling',
                'details'      => 'The AC unit in the bedroom has stopped cooling. It runs but only blows warm air. The temperature inside is unbearable. Please send a technician.',
                'topic_id'     => $this->topicMaintenance,
                'status'       => 5, // RESOLVED
                'ticket_no'    => str_pad($this->ticketId + 2, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-01-08 13:45:00',
                'updated_at'   => '2026-01-15 10:00:00',
                'deleted_at'   => null,
            ],
            // ── T35 (user 44, unit 18, prop 3) ── Request – Feb 2026 IN PROGRESS ──
            [
                'id'           => $this->ticketId + 3,
                'user_id'      => 44,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 18,
                'title'        => 'Request for early lease termination',
                'details'      => 'Due to a work relocation, I need to vacate before my lease ends on March 28. I plan to leave by March 10. Please advise on the procedure and any penalties that may apply.',
                'topic_id'     => $this->topicRequests,
                'status'       => 2, // INPROGRESS
                'ticket_no'    => str_pad($this->ticketId + 3, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-02-20 08:30:00',
                'updated_at'   => '2026-02-22 16:00:00',
                'deleted_at'   => null,
            ],
            // ── T36 (user 45, unit 29, prop 3) ── Safety – Nov 2025 CLOSED ──
            [
                'id'           => $this->ticketId + 4,
                'user_id'      => 45,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 29,
                'title'        => 'Broken door lock – security concern',
                'details'      => 'The main door lock of my unit is malfunctioning. The key sometimes refuses to turn, making it impossible to lock securely at night. This is a safety concern. Please fix ASAP.',
                'topic_id'     => $this->topicSafety,
                'status'       => 3, // CLOSE
                'ticket_no'    => str_pad($this->ticketId + 4, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2025-11-18 20:00:00',
                'updated_at'   => '2025-11-22 09:30:00',
                'deleted_at'   => null,
            ],
            // ── T41 (user 50, unit 26, prop 3) ── Utilities – Feb 2026 CLOSED ──
            [
                'id'           => $this->ticketId + 5,
                'user_id'      => 50,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 26,
                'title'        => 'Very low water pressure in the unit',
                'details'      => 'Water pressure in my unit has been very low for the past week. There is almost no water from the shower in the mornings. This is affecting daily routines.',
                'topic_id'     => $this->topicUtilities,
                'status'       => 3, // CLOSE
                'ticket_no'    => str_pad($this->ticketId + 5, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-02-03 11:00:00',
                'updated_at'   => '2026-02-08 15:30:00',
                'deleted_at'   => null,
            ],
            // ── T46 (user 55, unit 7, prop 4) ── Maintenance – Jan 2026 RESOLVED ──
            [
                'id'           => $this->ticketId + 6,
                'user_id'      => 55,
                'property_id'  => 4,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 7,
                'title'        => 'Ceiling light fixture detached – safety hazard',
                'details'      => 'The main ceiling light fixture in the living room has come loose and is now dangling by the wires. It is a serious safety hazard. Please send an electrician immediately.',
                'topic_id'     => $this->topicMaintenance,
                'status'       => 5, // RESOLVED
                'ticket_no'    => str_pad($this->ticketId + 6, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-01-20 14:00:00',
                'updated_at'   => '2026-01-25 10:00:00',
                'deleted_at'   => null,
            ],
            // ── T28 (user 37, unit 12, prop 3) ── Utilities – Mar 2026 OPEN ──
            [
                'id'           => $this->ticketId + 7,
                'user_id'      => 37,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 12,
                'title'        => 'March electricity invoice amount discrepancy',
                'details'      => 'My March electricity invoice appears higher than expected. The reading does not match my personal log. Can you please verify the meter reading before the due date?',
                'topic_id'     => $this->topicUtilities,
                'status'       => 1, // OPEN
                'ticket_no'    => str_pad($this->ticketId + 7, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-03-06 09:00:00',
                'updated_at'   => '2026-03-06 09:00:00',
                'deleted_at'   => null,
            ],
            // ── T43 (user 52, unit 20, prop 3) ── Request – Jan 2026 CLOSED ──
            [
                'id'           => $this->ticketId + 8,
                'user_id'      => 52,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 20,
                'title'        => 'Lease renewal inquiry',
                'details'      => 'My lease expires on January 17. I would like to inquire about the possibility of extending my stay for another 1–2 months. Please let me know the terms and availability.',
                'topic_id'     => $this->topicRequests,
                'status'       => 3, // CLOSE
                'ticket_no'    => str_pad($this->ticketId + 8, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-01-05 10:00:00',
                'updated_at'   => '2026-01-07 13:00:00',
                'deleted_at'   => null,
            ],
            // ── T40 (user 49, unit 23, prop 3) ── Safety – Dec 2025 CLOSE ──
            [
                'id'           => $this->ticketId + 9,
                'user_id'      => 49,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 23,
                'title'        => 'Smoke detector beeping every few minutes',
                'details'      => 'The smoke detector in my unit has been beeping continuously every few minutes. I believe the battery needs replacement. Please send maintenance at your earliest.',
                'topic_id'     => $this->topicSafety,
                'status'       => 3, // CLOSE
                'ticket_no'    => str_pad($this->ticketId + 9, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2025-12-10 21:30:00',
                'updated_at'   => '2025-12-12 10:00:00',
                'deleted_at'   => null,
            ],
            // ── T34 (user 43, unit 17, prop 3) ── Request – Nov 2025 RESOLVED (vacating) ──
            [
                'id'           => $this->ticketId + 10,
                'user_id'      => 43,
                'property_id'  => 3,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 17,
                'title'        => 'Notice of vacating – lease end December 2025',
                'details'      => 'I am writing to give formal notice that I will be vacating Unit 17 at the end of my lease on December 13, 2025. Please advise on the key return and move-out inspection process.',
                'topic_id'     => $this->topicRequests,
                'status'       => 5, // RESOLVED
                'ticket_no'    => str_pad($this->ticketId + 10, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2025-11-20 10:00:00',
                'updated_at'   => '2025-11-25 14:00:00',
                'deleted_at'   => null,
            ],
            // ── T46 (user 55, unit 7, prop 4) ── Maintenance – Mar 2026 OPEN ──
            [
                'id'           => $this->ticketId + 11,
                'user_id'      => 55,
                'property_id'  => 4,
                'owner_user_id'=> $this->ownerUserId,
                'unit_id'      => 7,
                'title'        => 'Kitchen exhaust fan making loud noise',
                'details'      => 'The kitchen exhaust fan has been making a grinding noise for the past week. It is distracting and may indicate a failing motor. Please have it inspected.',
                'topic_id'     => $this->topicMaintenance,
                'status'       => 1, // OPEN
                'ticket_no'    => str_pad($this->ticketId + 11, 8, '0', STR_PAD_LEFT),
                'created_at'   => '2026-03-08 11:30:00',
                'updated_at'   => '2026-03-08 11:30:00',
                'deleted_at'   => null,
            ],
        ];

        DB::table('tickets')->insert($tickets);

        // ── Ticket Replies ────────────────────────────────────────────────
        $ticketBase = $this->ticketId; // = 5

        $replies = [
            // ── Ticket (ticketBase+0): leaking faucet – CLOSED ──────────
            ['ticket_id' => $ticketBase + 0, 'user_id' => $this->ownerUserId,
             'reply' => 'Thank you for reporting this. A plumber has been scheduled to visit your unit on November 7th between 9 AM – 12 PM. Please make sure someone is present.',
             'created_at' => '2025-11-05 14:00:00', 'updated_at' => '2025-11-05 14:00:00'],
            ['ticket_id' => $ticketBase + 0, 'user_id' => 37,
             'reply' => 'Understood, I will be available that morning. Thank you for the quick action!',
             'created_at' => '2025-11-05 16:30:00', 'updated_at' => '2025-11-05 16:30:00'],
            ['ticket_id' => $ticketBase + 0, 'user_id' => $this->ownerUserId,
             'reply' => 'The plumber has repaired the faucet. Please confirm the issue is resolved. Closing this ticket.',
             'created_at' => '2025-11-10 14:00:00', 'updated_at' => '2025-11-10 14:00:00'],

            // ── Ticket (ticketBase+1): electricity bill – RESOLVED ────────
            ['ticket_id' => $ticketBase + 1, 'user_id' => $this->ownerUserId,
             'reply' => 'We have reviewed your December meter reading. The consumption is slightly higher than average – possibly due to holiday appliance usage and common area allocation. We will send you the detailed breakdown.',
             'created_at' => '2025-12-16 10:00:00', 'updated_at' => '2025-12-16 10:00:00'],
            ['ticket_id' => $ticketBase + 1, 'user_id' => 38,
             'reply' => 'Thank you for the explanation. I have reviewed it with my housemates and we accept the bill. We will be more careful next month.',
             'created_at' => '2025-12-18 11:30:00', 'updated_at' => '2025-12-18 11:30:00'],
            ['ticket_id' => $ticketBase + 1, 'user_id' => $this->ownerUserId,
             'reply' => 'Appreciated! Your December electricity bill is confirmed. Marking this as resolved.',
             'created_at' => '2025-12-20 11:00:00', 'updated_at' => '2025-12-20 11:00:00'],

            // ── Ticket (ticketBase+2): AC not cooling – RESOLVED ─────────
            ['ticket_id' => $ticketBase + 2, 'user_id' => $this->ownerUserId,
             'reply' => 'We have logged your complaint. An HVAC technician is scheduled for January 10th between 1 PM – 5 PM. Please ensure access to the unit.',
             'created_at' => '2026-01-09 09:00:00', 'updated_at' => '2026-01-09 09:00:00'],
            ['ticket_id' => $ticketBase + 2, 'user_id' => 40,
             'reply' => 'The technician came but said the refrigerant is low and needs a recharge. When will this be done?',
             'created_at' => '2026-01-10 17:00:00', 'updated_at' => '2026-01-10 17:00:00'],
            ['ticket_id' => $ticketBase + 2, 'user_id' => $this->ownerUserId,
             'reply' => 'Refrigerant has been recharged as of January 14. Please confirm the AC is now cooling properly. Resolving this ticket.',
             'created_at' => '2026-01-15 10:00:00', 'updated_at' => '2026-01-15 10:00:00'],
            ['ticket_id' => $ticketBase + 2, 'user_id' => 40,
             'reply' => 'Yes, the AC is working great now. Thank you!',
             'created_at' => '2026-01-15 12:00:00', 'updated_at' => '2026-01-15 12:00:00'],

            // ── Ticket (ticketBase+3): early termination – IN PROGRESS ────
            ['ticket_id' => $ticketBase + 3, 'user_id' => $this->ownerUserId,
             'reply' => 'We have received your early termination request. Per the lease agreement, a 30-day written notice is required. An early termination fee equivalent to 1 month\'s rent (₱6,500) may apply. Please submit a formal notice in writing.',
             'created_at' => '2026-02-22 16:00:00', 'updated_at' => '2026-02-22 16:00:00'],
            ['ticket_id' => $ticketBase + 3, 'user_id' => 44,
             'reply' => 'Understood. I will submit the formal notice this week. Please let me know if there are any documents I need to prepare for the move-out inspection.',
             'created_at' => '2026-02-23 09:00:00', 'updated_at' => '2026-02-23 09:00:00'],

            // ── Ticket (ticketBase+4): broken door lock – CLOSED ─────────
            ['ticket_id' => $ticketBase + 4, 'user_id' => $this->ownerUserId,
             'reply' => 'We take security concerns very seriously. A locksmith is being dispatched tomorrow, November 19. As an immediate measure, a temporary padlock will be provided tonight.',
             'created_at' => '2025-11-18 22:00:00', 'updated_at' => '2025-11-18 22:00:00'],
            ['ticket_id' => $ticketBase + 4, 'user_id' => 45,
             'reply' => 'The locksmith arrived today and replaced the lock. Everything is secure now. Thank you for the quick response!',
             'created_at' => '2025-11-22 09:30:00', 'updated_at' => '2025-11-22 09:30:00'],

            // ── Ticket (ticketBase+5): water pressure – CLOSED ───────────
            ['ticket_id' => $ticketBase + 5, 'user_id' => $this->ownerUserId,
             'reply' => 'We are aware of the low water pressure issue affecting several units on your floor. A repair team is coordinating with the water supply company. We expect resolution within 3–5 days.',
             'created_at' => '2026-02-04 10:00:00', 'updated_at' => '2026-02-04 10:00:00'],
            ['ticket_id' => $ticketBase + 5, 'user_id' => 50,
             'reply' => 'Water pressure is fully restored as of this morning. Thank you for handling this quickly!',
             'created_at' => '2026-02-08 15:30:00', 'updated_at' => '2026-02-08 15:30:00'],

            // ── Ticket (ticketBase+6): ceiling light – RESOLVED ──────────
            ['ticket_id' => $ticketBase + 6, 'user_id' => $this->ownerUserId,
             'reply' => 'This is a priority safety issue. Please do NOT attempt to handle the wiring yourself. An electrician will visit on January 22nd between 9 AM – 1 PM.',
             'created_at' => '2026-01-20 16:00:00', 'updated_at' => '2026-01-20 16:00:00'],
            ['ticket_id' => $ticketBase + 6, 'user_id' => 55,
             'reply' => 'The electrician fixed the ceiling fixture this morning. It is secured and working perfectly. Thank you!',
             'created_at' => '2026-01-25 10:00:00', 'updated_at' => '2026-01-25 10:00:00'],

            // ── Ticket (ticketBase+7): March electricity – OPEN (no reply) ──
            // No reply yet

            // ── Ticket (ticketBase+8): lease renewal – CLOSED ────────────
            ['ticket_id' => $ticketBase + 8, 'user_id' => $this->ownerUserId,
             'reply' => 'Thank you for your inquiry. Unfortunately, Unit 20 has been pre-committed to a new tenant starting February 1, 2026. We are unable to extend your current lease. Please coordinate with us for a smooth move-out.',
             'created_at' => '2026-01-07 13:00:00', 'updated_at' => '2026-01-07 13:00:00'],

            // ── Ticket (ticketBase+9): smoke detector – CLOSED ───────────
            ['ticket_id' => $ticketBase + 9, 'user_id' => $this->ownerUserId,
             'reply' => 'We have dispatched a maintenance staff to replace the smoke detector battery. They will arrive on December 12th in the morning.',
             'created_at' => '2025-12-11 09:00:00', 'updated_at' => '2025-12-11 09:00:00'],
            ['ticket_id' => $ticketBase + 9, 'user_id' => 49,
             'reply' => 'Battery replaced! The detector is working fine now. Thank you for the quick service.',
             'created_at' => '2025-12-12 10:00:00', 'updated_at' => '2025-12-12 10:00:00'],

            // ── Ticket (ticketBase+10): vacating notice – RESOLVED ────────
            ['ticket_id' => $ticketBase + 10, 'user_id' => $this->ownerUserId,
             'reply' => 'Thank you for the advance notice. We have noted your move-out date as December 13, 2025. Please ensure all belongings are cleared and unit keys are returned by 12 PM on that day. A move-out inspection will be conducted. Your security deposit will be processed after assessment.',
             'created_at' => '2025-11-21 11:00:00', 'updated_at' => '2025-11-21 11:00:00'],
            ['ticket_id' => $ticketBase + 10, 'user_id' => 43,
             'reply' => 'Understood. I will complete the move-out by December 13 at 12 PM and will coordinate the key return. Thank you.',
             'created_at' => '2025-11-25 14:00:00', 'updated_at' => '2025-11-25 14:00:00'],

            // ── Ticket (ticketBase+11): kitchen exhaust fan – OPEN (no reply) ──
            // No reply yet
        ];

        // Add IDs and deleted_at to each reply
        $replyRows = [];
        foreach ($replies as $r) {
            $replyRows[] = array_merge(
                ['id' => $this->replyId++, 'deleted_at' => null],
                $r
            );
        }

        foreach (array_chunk($replyRows, 50) as $chunk) {
            DB::table('ticket_replies')->insert($chunk);
        }
    }

    // =========================================================================
    //  MAINTENANCE REQUESTS
    // =========================================================================
    private function seedMaintenanceRequests(): void
    {
        $rows = [];

        $items = [
            // ── T28 unit 12: plumbing – Nov 2025 COMPLETE ────────────────
            [
                'created_by'    => 37,
                'property_id'   => 3,
                'unit_id'       => 12,
                'issue_id'      => $this->issuePlumbing,
                'details'       => 'Bathroom faucet leaking continuously even when fully shut. Dripping noise and water wastage.',
                'status'        => 1,
                'amount'        => 350.00,
                'created_date'  => '2025-11-05',
                'resolved_date' => '2025-11-07',
                'created_at'    => '2025-11-05 10:35:00',
                'updated_at'    => '2025-11-07 15:00:00',
            ],
            // ── T28 unit 12: structural – Feb 2026 IN PROGRESS ───────────
            [
                'created_by'    => 37,
                'property_id'   => 3,
                'unit_id'       => 12,
                'issue_id'      => $this->issueCommon,
                'details'       => 'Hallway light on the floor has been flickering and went out completely. Affects multiple units on the same floor.',
                'status'        => 1,
                'amount'        => 450.00,
                'created_date'  => '2026-02-12',
                'resolved_date' => '2026-02-14',
                'created_at'    => '2026-02-12 08:00:00',
                'updated_at'    => '2026-02-14 11:00:00',
            ],
            // ── T31 unit 13: HVAC – Jan 2026 COMPLETE ────────────────────
            [
                'created_by'    => 40,
                'property_id'   => 3,
                'unit_id'       => 13,
                'issue_id'      => $this->issueHvac,
                'details'       => 'AC unit blowing warm air. Technician confirmed refrigerant low. Needs recharge.',
                'status'        => 1,
                'amount'        => 1800.00,
                'created_date'  => '2026-01-08',
                'resolved_date' => '2026-01-14',
                'created_at'    => '2026-01-08 13:50:00',
                'updated_at'    => '2026-01-14 16:00:00',
            ],
            // ── T34 unit 17: structural – Nov 2025 IN PROGRESS (still open) ─
            [
                'created_by'    => 43,
                'property_id'   => 3,
                'unit_id'       => 17,
                'issue_id'      => $this->issueStructural,
                'details'       => 'Wall crack near the north-east window has been gradually widening – now approximately 5 mm wide and 20 cm long. May indicate foundation settling.',
                'status'        => 2,
                'amount'        => 0.00,
                'created_date'  => '2025-11-20',
                'resolved_date' => null,
                'created_at'    => '2025-11-20 09:00:00',
                'updated_at'    => '2025-11-25 10:00:00',
            ],
            // ── T35 unit 18: plumbing – Dec 2025 COMPLETE ────────────────
            [
                'created_by'    => 44,
                'property_id'   => 3,
                'unit_id'       => 18,
                'issue_id'      => $this->issuePlumbing,
                'details'       => 'Kitchen sink drain is slow and water pools up during dish washing. Likely a partial clog.',
                'status'        => 1,
                'amount'        => 400.00,
                'created_date'  => '2025-12-10',
                'resolved_date' => '2025-12-12',
                'created_at'    => '2025-12-10 11:00:00',
                'updated_at'    => '2025-12-12 10:30:00',
            ],
            // ── T36 unit 29: safety – Nov 2025 COMPLETE ──────────────────
            [
                'created_by'    => 45,
                'property_id'   => 3,
                'unit_id'       => 29,
                'issue_id'      => $this->issueSafety,
                'details'       => 'Main door lock cylinder is broken. Key sticks and unit cannot be securely locked from outside.',
                'status'        => 1,
                'amount'        => 650.00,
                'created_date'  => '2025-11-18',
                'resolved_date' => '2025-11-20',
                'created_at'    => '2025-11-18 20:05:00',
                'updated_at'    => '2025-11-20 14:00:00',
            ],
            // ── T40 unit 23: safety – Dec 2025 COMPLETE ──────────────────
            [
                'created_by'    => 49,
                'property_id'   => 3,
                'unit_id'       => 23,
                'issue_id'      => $this->issueSafety,
                'details'       => 'Smoke detector beeping every few minutes. Battery depleted.',
                'status'        => 1,
                'amount'        => 50.00,
                'created_date'  => '2025-12-10',
                'resolved_date' => '2025-12-12',
                'created_at'    => '2025-12-10 21:35:00',
                'updated_at'    => '2025-12-12 10:30:00',
            ],
            // ── T41 unit 26: plumbing – Feb 2026 COMPLETE ────────────────
            [
                'created_by'    => 50,
                'property_id'   => 3,
                'unit_id'       => 26,
                'issue_id'      => $this->issuePlumbing,
                'details'       => 'Very low water pressure in unit, especially in the mornings. Shower and tap have minimal flow for 2–3 hours daily.',
                'status'        => 1,
                'amount'        => 500.00,
                'created_date'  => '2026-02-03',
                'resolved_date' => '2026-02-07',
                'created_at'    => '2026-02-03 11:05:00',
                'updated_at'    => '2026-02-07 16:00:00',
            ],
            // ── T29 unit 21: common area – Dec 2025 COMPLETE ─────────────
            [
                'created_by'    => 38,
                'property_id'   => 3,
                'unit_id'       => 21,
                'issue_id'      => $this->issueCommon,
                'details'       => 'Corridor light on Floor 3 has been out for two weeks. Very dark at night and a safety concern.',
                'status'        => 1,
                'amount'        => 250.00,
                'created_date'  => '2025-12-05',
                'resolved_date' => '2025-12-08',
                'created_at'    => '2025-12-05 19:00:00',
                'updated_at'    => '2025-12-08 11:00:00',
            ],
            // ── T46 unit 7: electrical – Jan 2026 COMPLETE ───────────────
            [
                'created_by'    => 55,
                'property_id'   => 4,
                'unit_id'       => 7,
                'issue_id'      => $this->issueElectrical,
                'details'       => 'Ceiling light fixture in living room dangling by wires after mounting screws failed. Safety hazard.',
                'status'        => 1,
                'amount'        => 900.00,
                'created_date'  => '2026-01-20',
                'resolved_date' => '2026-01-22',
                'created_at'    => '2026-01-20 14:05:00',
                'updated_at'    => '2026-01-22 12:00:00',
            ],
            // ── T46 unit 7: HVAC – Mar 2026 PENDING ──────────────────────
            [
                'created_by'    => 55,
                'property_id'   => 4,
                'unit_id'       => 7,
                'issue_id'      => $this->issueHvac,
                'details'       => 'Kitchen exhaust fan making grinding noise. Likely worn-out motor bearing. Has been ongoing for about one week.',
                'status'        => 3,
                'amount'        => 0.00,
                'created_date'  => '2026-03-08',
                'resolved_date' => null,
                'created_at'    => '2026-03-08 11:35:00',
                'updated_at'    => '2026-03-08 11:35:00',
            ],
            // ── T50 unit 6: electrical – Mar 2026 PENDING ────────────────
            [
                'created_by'    => 59,
                'property_id'   => 3,
                'unit_id'       => 6,
                'issue_id'      => $this->issueElectrical,
                'details'       => 'Electrical outlet in bedroom sparks when plugging in appliances. Faint burning smell noticed. Possible wiring fault.',
                'status'        => 3,
                'amount'        => 0.00,
                'created_date'  => '2026-03-10',
                'resolved_date' => null,
                'created_at'    => '2026-03-10 14:00:00',
                'updated_at'    => '2026-03-10 14:00:00',
            ],
        ];

        foreach ($items as $item) {
            $id = $this->mreqId++;
            $rows[] = array_merge([
                'id'           => $id,
                'request_id'   => 'M' . str_pad($id, 7, '0', STR_PAD_LEFT),
                'owner_user_id'=> $this->ownerUserId,
                'attach_id'    => null,
                'invoice_id'   => null,
                'deleted_at'   => null,
            ], $item);
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('maintenance_requests')->insert($chunk);
        }
    }
}
