<?php

namespace App\Services;

use App\Http\Requests\MaintainerRequest;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportService
{
    public function earning()
    {
        $request = request()->all();

        $invoiceTypeSummary = DB::table('invoice_items')
            ->leftJoin('invoice_types', 'invoice_items.invoice_type_id', '=', 'invoice_types.id')
            ->select(
                'invoice_items.invoice_id',
                DB::raw("GROUP_CONCAT(DISTINCT invoice_types.name ORDER BY invoice_types.name SEPARATOR ', ') as invoice_type_names"),
                DB::raw('COUNT(invoice_items.id) as line_item_count')
            )
            ->groupBy('invoice_items.invoice_id');

        $invoice = Invoice::query()
            ->join('properties', 'invoices.property_id', '=', 'properties.id')
            ->join('property_units', 'invoices.property_unit_id', '=', 'property_units.id')
            ->join('orders', 'invoices.order_id', '=', 'orders.id')
            ->leftJoin('gateways', 'orders.gateway_id', '=', 'gateways.id')
            ->leftJoinSub($invoiceTypeSummary, 'invoice_type_summary', function ($join) {
                $join->on('invoice_type_summary.invoice_id', '=', 'invoices.id');
            })
            ->select(
                'invoices.id',
                'invoices.name',
                'invoices.invoice_no',
                'invoices.amount',
                'invoices.tax_amount',
                'orders.created_at as paid_at',
                'orders.bank_name',
                'gateways.title as gateway_title',
                'properties.name as property_name',
                'property_units.unit_name',
                'invoice_type_summary.invoice_type_names',
                'invoice_type_summary.line_item_count'
            )
            ->where('invoices.owner_user_id', getOwnerUserId())
            ->where('invoices.status', INVOICE_STATUS_PAID)
            ->where('orders.payment_status', ORDER_PAYMENT_STATUS_PAID);

        if ($request['property_id'] != null) {
            $invoice->where('invoices.property_id', $request['property_id']);
        }

        if ($request['unit_id'] != null) {
            $invoice->where('invoices.property_unit_id', $request['unit_id']);
        }

        if (($request['invoice_type'] ?? null) != null) {
            $selectedType = Str::lower(trim($request['invoice_type']));

            $invoice->whereExists(function ($query) use ($selectedType) {
                $query->select(DB::raw(1))
                    ->from('invoice_items as invoice_item_filter')
                    ->leftJoin('invoice_types as invoice_type_filter', 'invoice_item_filter.invoice_type_id', '=', 'invoice_type_filter.id')
                    ->whereColumn('invoice_item_filter.invoice_id', 'invoices.id')
                    ->where(function ($typeQuery) use ($selectedType) {
                        if ($selectedType === 'rental') {
                            $typeQuery->whereRaw('LOWER(invoice_type_filter.name) LIKE ?', ['%rent%']);
                        } elseif ($selectedType === 'water') {
                            $typeQuery->whereRaw('LOWER(invoice_type_filter.name) LIKE ?', ['%water%']);
                        } elseif ($selectedType === 'electric') {
                            $typeQuery->whereRaw('LOWER(invoice_type_filter.name) LIKE ?', ['%electric%']);
                        } elseif ($selectedType === 'internet') {
                            $typeQuery->whereRaw('LOWER(invoice_type_filter.name) LIKE ?', ['%internet%']);
                        } else {
                            $typeQuery->whereRaw('LOWER(COALESCE(invoice_type_filter.name, "")) NOT LIKE ?', ['%rent%'])
                                ->whereRaw('LOWER(COALESCE(invoice_type_filter.name, "")) NOT LIKE ?', ['%water%'])
                                ->whereRaw('LOWER(COALESCE(invoice_type_filter.name, "")) NOT LIKE ?', ['%electric%'])
                                ->whereRaw('LOWER(COALESCE(invoice_type_filter.name, "")) NOT LIKE ?', ['%internet%']);
                        }
                    });
            });
        } elseif (($request['invoice_type_id'] ?? null) != null) {
            $invoice->whereExists(function ($query) use ($request) {
                $query->select(DB::raw(1))
                    ->from('invoice_items as invoice_item_filter')
                    ->whereColumn('invoice_item_filter.invoice_id', 'invoices.id')
                    ->where('invoice_item_filter.invoice_type_id', $request['invoice_type_id']);
            });
        }

        if ($request['start_date'] != null && $request['end_date'] != null) {
            $startDate = date('Y-m-d H:i:s', strtotime($request['start_date']));
            $endDate = date('Y-m-d H:i:s', strtotime($request['end_date'] . ' 23:59:59'));
            $invoice->whereBetween('orders.created_at', [$startDate, $endDate]);
        }

        $totalAmount = (clone $invoice)->sum('invoices.amount');
        $totalTaxAmount = (clone $invoice)->sum('invoices.tax_amount');
        $invoiceCount = (clone $invoice)->count('invoices.id');
        $netTotal = $totalAmount - $totalTaxAmount;

        return datatables($invoice)
            ->addIndexColumn()
            ->addColumn('invoice', function ($invoice) {
                $subTitle = $invoice->name && $invoice->name !== 'INV'
                    ? '<p class="font-13 mb-0 text-muted">' . e($invoice->name) . '</p>'
                    : '';

                return '<div class="text-start"><h6 class="mb-0">' . e($invoice->invoice_no) . '</h6>' . $subTitle . '</div>';
            })
            ->addColumn('invoice_type', function ($invoice) {
                $typeText = collect(explode(',', $invoice->invoice_type_names ?: __('Rental')))
                    ->map(fn ($type) => trim($type))
                    ->filter()
                    ->map(function ($type) {
                        $lowerType = Str::lower($type);

                        return match (true) {
                            Str::contains($lowerType, 'rent') => __('Rental'),
                            Str::contains($lowerType, 'electric') => __('Electric'),
                            Str::contains($lowerType, 'water') => __('Water'),
                            Str::contains($lowerType, 'internet') => __('Internet'),
                            default => Str::title($type),
                        };
                    })
                    ->unique()
                    ->implode(', ');

                $itemCount = (int) ($invoice->line_item_count ?? 0);
                $itemSummary = $itemCount > 0
                    ? '<p class="font-13 mb-0 text-muted">' . $itemCount . ' ' . __('item(s)') . '</p>'
                    : '';

                return '<div class="text-start"><h6 class="mb-0">' . e($typeText ?: __('Rental')) . '</h6>' . $itemSummary . '</div>';
            })
            ->addColumn('property', function ($invoice) {
                return $invoice->property_name;
            })
            ->addColumn('unit', function ($invoice) {
                return $invoice->unit_name;
            })
            ->addColumn('date', function ($item) {
                return date('Y-m-d h:i A', strtotime($item->paid_at));
            })
            ->addColumn('gateway', function ($invoice) {
                return $invoice->gateway_title ?? $invoice->bank_name ?? __('N/A');
            })
            ->addColumn('tax_amount', function ($invoice) {
                return currencyPrice($invoice->tax_amount);
            })
            ->addColumn('amount', function ($invoice) {
                return currencyPrice($invoice->amount);
            })
            ->with('total', round((float) $totalAmount, 2))
            ->with('tax_amount', round((float) $totalTaxAmount, 2))
            ->with('net_total', round((float) $netTotal, 2))
            ->with('invoice_count', $invoiceCount)
            ->rawColumns(['invoice', 'invoice_type', 'property', 'unit', 'date', 'gateway', 'tax_amount', 'amount'])
            ->make(true);
    }

    public function lossProfitByMonth()
    {
        $incomes = DB::table('orders')
            ->join('invoices', 'orders.invoice_id', '=', 'invoices.id')
            ->select(
                DB::raw('sum(orders.amount) as `income`'),
                DB::raw("DATE_FORMAT(orders.created_at,'%Y-%m') as month"),
            )
            ->whereNull('orders.deleted_at')
            ->where('orders.payment_status', ORDER_PAYMENT_STATUS_PAID)
            ->where('invoices.owner_user_id', getOwnerUserId())
            ->groupBy(DB::raw('YEAR(orders.created_at),MONTH(orders.created_at)'))
            ->get();

        $maxInvDate = '2000-12';
        $minInvDate = '2034-01';
        foreach ($incomes as $invoice) {
            if ($invoice->month > $maxInvDate) {
                $maxInvDate = $invoice->month;
            }
            if ($invoice->month < $minInvDate) {
                $minInvDate = $invoice->month;
            }
        }
        $expenses = Expense::query()
            ->select(
                DB::raw('sum(total_amount) as `expense`'),
                DB::raw("DATE_FORMAT(created_at,'%Y-%m') as month"),
            )
            ->where('expenses.owner_user_id', getOwnerUserId())
            ->groupBy(DB::raw('YEAR(created_at),MONTH(created_at)'))
            ->get();

        foreach ($expenses as $expense) {
            if ($expense->month > $maxInvDate) {
                $maxInvDate = $expense->month;
            }
            if ($expense->month < $minInvDate) {
                $minInvDate = $expense->month;
            }
        }

        $data = [];
        $currentMonth = $minInvDate;
        while (1) {
            if ($currentMonth > $maxInvDate) {
                break;
            }
            $data[$currentMonth] = [
                'income' => 0,
                'expense' => 0,
                'month' => $currentMonth,
            ];
            $currentMonth = date('Y-m', strtotime("+1 months", strtotime($currentMonth)));
        }
        foreach ($incomes as $invoice) {
            $data[$invoice->month]['income'] = $invoice->income;
        }
        foreach ($expenses as $invoice) {
            $data[$invoice->month]['expense'] = $invoice->expense;
        }
        return $data;
    }

    public function expenses()
    {
        $request = request()->all();
        $expenses = Expense::query()
            ->join('properties', 'expenses.property_id', '=', 'properties.id')
            ->join('property_units', 'expenses.property_unit_id', '=', 'property_units.id')
            ->where('expenses.owner_user_id', getOwnerUserId())
            ->select('expenses.id', 'expenses.name', 'expenses.total_amount', 'expenses.created_at', 'properties.name as property_name', 'property_units.unit_name');

        if ($request['property_id'] != null) {
            $expenses->where('expenses.property_id', $request['property_id']);
        }

        if ($request['unit_id'] != null) {
            $expenses->where('expenses.property_unit_id', $request['unit_id']);
        }

        if ($request['start_date'] != null && $request['end_date'] != null) {
            $startDate = date('Y-m-d H:i:s', strtotime($request['start_date']));
            $endDate = date('Y-m-d H:i:s', strtotime($request['end_date'] . ' 23:59:59'));
            $expenses->whereBetween('expenses.created_at', [$startDate, $endDate]);
        }

        $totalAmount = (clone $expenses)->sum('expenses.total_amount');
        $expenseCount = (clone $expenses)->count('expenses.id');
        $averageAmount = $expenseCount > 0 ? ($totalAmount / $expenseCount) : 0;

        return datatables($expenses)
            ->addIndexColumn()
            ->addColumn('name', function ($expense) {
                return $expense->name;
            })
            ->addColumn('property', function ($expense) {
                return $expense->property_name;
            })
            ->addColumn('unit', function ($expense) {
                return $expense->unit_name;
            })
            ->addColumn('date', function ($item) {
                return $item->created_at->format('Y-m-d');
            })
            ->addColumn('amount', function ($expense) {
                return currencyPrice($expense->total_amount);
            })
            ->with('total', round((float) $totalAmount, 2))
            ->with('expense_count', $expenseCount)
            ->with('average_amount', round((float) $averageAmount, 2))
            ->rawColumns(['name', 'property', 'unit', 'date', 'amount'])
            ->make(true);
    }

    public function leases()
    {
        $request = request()->all();
        $tenants = Tenant::query()
            ->join('users', 'tenants.user_id', '=', 'users.id')
            ->join('properties', 'tenants.property_id', '=', 'properties.id')
            ->join('property_units', 'tenants.unit_id', '=', 'property_units.id')
            ->whereNull('users.deleted_at')
            ->where('tenants.owner_user_id', getOwnerUserId())
            ->select('tenants.*', 'users.first_name', 'users.last_name', 'properties.name as property_name', 'property_units.unit_name');

        $leaseCount = (clone $tenants)->count('tenants.id');

        return datatables($tenants)
            ->addIndexColumn()
            ->addColumn('name', function ($tenant) {
                return  $tenant->first_name . ' ' . $tenant->last_name;
            })
            ->addColumn('property', function ($tenant) {
                return $tenant->property_name;
            })
            ->addColumn('unit', function ($tenant) {
                return $tenant->unit_name;
            })
            ->addColumn('start_date', function ($item) {
                return $item->lease_start_date;
            })
            ->addColumn('end_date', function ($item) {
                return $item->lease_end_date;
            })
            ->with('lease_count', $leaseCount)
            ->rawColumns(['name'])
            ->make(true);
    }

    public function occupancy()
    {
        $properties = Property::query()
            ->leftJoin('tenants', ['properties.id' => 'tenants.property_id', 'tenants.status' => (DB::raw(TENANT_STATUS_ACTIVE))])
            ->selectRaw('properties.number_of_unit - (COUNT(tenants.id)) as available_unit,properties.*')
            ->groupBy('properties.id')
            ->where('properties.owner_user_id', getOwnerUserId());

        $propertySummary = (clone $properties)->get();
        $propertyCount = $propertySummary->count();
        $totalUnits = $propertySummary->sum('number_of_unit');
        $availableUnits = $propertySummary->sum('available_unit');
        $occupiedUnits = $totalUnits - $availableUnits;

        return datatables($properties)
            ->addIndexColumn()
            ->addColumn('property_name', function ($property) {
                return  $property->name;
            })
            ->addColumn('address', function ($property) {
                return  $property->propertyDetail?->address;
            })
            ->addColumn('unit', function ($property) {
                return  $property->number_of_unit;
            })
            ->addColumn('available', function ($property) {
                return $property->available_unit;
            })
            ->addColumn('turn_over', function ($property) {
                $turnOver = ($property->available_unit / $property->number_of_unit) * 100;
                return $turnOver . '%';
            })
            ->with('property_count', $propertyCount)
            ->with('total_units', $totalUnits)
            ->with('available_units', $availableUnits)
            ->with('occupied_units', $occupiedUnits)
            ->rawColumns(['property_name', 'turn_over'])
            ->make(true);
    }

    public function maintenance()
    {
        $maintenance = MaintenanceRequest::query()
            ->join('properties', 'maintenance_requests.property_id', '=', 'properties.id')
            ->join('property_units', 'maintenance_requests.unit_id', '=', 'property_units.id')
            ->join('tenants', 'maintenance_requests.unit_id', '=', 'tenants.unit_id')
            ->join('users', 'tenants.user_id', '=', 'users.id')
            ->join('maintenance_issues', 'maintenance_requests.issue_id', '=', 'maintenance_issues.id')
            ->whereNull('users.deleted_at')
            ->where('maintenance_requests.owner_user_id', getOwnerUserId())
            ->select('maintenance_requests.*', 'properties.name as property_name', 'maintenance_issues.name as issue_name', 'property_units.unit_name', 'users.first_name', 'users.last_name');

        $maintenanceSummary = (clone $maintenance)->get();

        return datatables($maintenance)
            ->addIndexColumn()
            ->addColumn('tenant_name', function ($maintenance) {
                return $maintenance->first_name . ' ' . $maintenance->last_name;
            })
            ->addColumn('status', function ($maintenance) {
                if ($maintenance->status == MAINTENANCE_REQUEST_STATUS_COMPLETE) {
                    return '<div class="status-btn status-btn-green font-13 radius-4">' . __('Completed') . '</div>';
                } elseif ($maintenance->status == MAINTENANCE_REQUEST_STATUS_INPROGRESS) {
                    return '<div class="status-btn status-btn-orange font-13 radius-4">' . __('In Progress') . '</div>';
                } else {
                    return '<div class="status-btn status-btn-red font-13 radius-4">' . __('Pending') . '</div>';
                }
            })
            ->with('maintenance_count', $maintenanceSummary->count())
            ->with('completed_count', $maintenanceSummary->where('status', MAINTENANCE_REQUEST_STATUS_COMPLETE)->count())
            ->with('inprogress_count', $maintenanceSummary->where('status', MAINTENANCE_REQUEST_STATUS_INPROGRESS)->count())
            ->with('pending_count', $maintenanceSummary->where('status', MAINTENANCE_REQUEST_STATUS_PENDING)->count())
            ->rawColumns(['status'])
            ->make(true);
    }

    public function tenant()
    {
        $tenants = Tenant::query()
            ->join('users', 'tenants.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->leftJoin('properties', 'tenants.property_id', '=', 'properties.id')
            ->leftJoin('property_units', 'tenants.unit_id', '=', 'property_units.id')
            ->leftJoin(DB::raw('(select tenant_id, SUM(amount) as paid from invoices where status = 1 group By tenant_id) as inv_paid'), ['inv_paid.tenant_id' => 'tenants.id'])
            ->leftJoin(DB::raw('(select tenant_id, SUM(amount) as due from invoices where status = 0 group By tenant_id) as inv_due'), ['inv_due.tenant_id' => 'tenants.id'])
            ->select(['tenants.*', 'inv_paid.paid', 'inv_due.due', 'users.first_name', 'users.last_name', 'users.contact_number', 'users.email', 'property_units.unit_name', 'properties.name as property_name'])
            ->where('tenants.owner_user_id', getOwnerUserId());

        $tenantSummary = (clone $tenants)->get();
        $paidTotal = $tenantSummary->sum(function ($tenant) {
            return (float) ($tenant->paid ?? 0);
        });
        $dueTotal = $tenantSummary->sum(function ($tenant) {
            return (float) ($tenant->due ?? 0);
        });

        return datatables($tenants)
            ->addIndexColumn()
            ->addColumn('name', function ($tenant) {
                return $tenant->first_name . ' ' . $tenant->last_name;
            })
            ->addColumn('email', function ($tenant) {
                return $tenant->email;
            })
            ->addColumn('contact', function ($tenant) {
                return $tenant->contact_number;
            })
            ->addColumn('property', function ($tenant) {
                return $tenant->property_name;
            })
            ->addColumn('unit', function ($tenant) {
                return $tenant->unit_name;
            })
            ->addColumn('paid', function ($tenant) {
                return currencyPrice($tenant->paid);
            })
            ->addColumn('due', function ($tenant) {
                return currencyPrice($tenant->due);
            })
            ->addColumn('status', function ($tenant) {
                $html = '';
                if ($tenant->status == TENANT_STATUS_ACTIVE) {
                    $html = ' <div class="status-btn status-btn-green font-13 radius-4">' . __('Active') . '</div>';
                } elseif ($tenant->status == TENANT_STATUS_INACTIVE) {
                    $html = ' <div class="status-btn status-btn-orange font-13 radius-4">' . __('Inactive') . '</div>';
                } elseif ($tenant->status == TENANT_STATUS_DRAFT) {
                    $html = ' <div class="status-btn status-btn-blue font-13 radius-4">' . __('Draft') . '</div>';
                } elseif ($tenant->status == TENANT_STATUS_CLOSE) {
                    $html = ' <div class="status-btn status-btn-red font-13 radius-4">' . __('Close') . '</div>';
                }
                return $html;
            })

            ->with('tenant_count', $tenantSummary->count())
            ->with('active_count', $tenantSummary->where('status', TENANT_STATUS_ACTIVE)->count())
            ->with('paid_total', round((float) $paidTotal, 2))
            ->with('due_total', round((float) $dueTotal, 2))
            ->rawColumns(['name', 'property', 'status'])
            ->make(true);
    }
}
