@extends('owner.layouts.app')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <div class="page-content-wrapper bg-white p-30 radius-20">
                    <div class="row">
                        <div class="col-12">
                            <div
                                class="page-title-box d-sm-flex align-items-center justify-content-between border-bottom mb-20">
                                <div class="page-title-left">
                                    <h3 class="mb-sm-0">{{ $pageTitle }}</h3>
                                </div>
                                <div class="page-title-right">
                                    <ol class="breadcrumb mb-0">
                                        <li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}"
                                                title="Dashboard">{{ __('Dashboard') }}</a></li>
                                        <li class="breadcrumb-item" aria-current="page">{{ __('Report') }}</li>
                                        <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="tenants-top-bar">
                            <div class="property-search-inner-bg bg-off-white theme-border radius-4 p-25 pb-0 mb-25">
                                <form action="">
                                    <div class="row">
                                        <div class="col-lg-3 col-md-6 mb-25">
                                            <select class="form-select flex-shrink-0" name="property_id" id="property_id">
                                                <option value="" selected>--{{ __('Select Property') }}--</option>
                                                @foreach ($properties as $property)
                                                    <option value="{{ $property->id }}">{{ $property->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-2 col-md-6 mb-25">
                                            <select class="form-select flex-shrink-0" name="unit_id" id="unit_id">
                                                <option value="" selected>--{{ __('Select Option') }}--</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-6 mb-25">
                                            <select class="form-select flex-shrink-0" name="invoice_type" id="invoice_type">
                                                <option value="" selected>--{{ __('Invoice Type') }}--</option>
                                                @foreach ($invoiceTypes as $invoiceType)
                                                    <option value="{{ $invoiceType['value'] }}">{{ $invoiceType['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-6 mb-25">
                                            <div class="input-group">
                                                <span class="input-group-text">{{ __('From') }}</span>
                                                <input type="date" class="form-control" placeholder="Start Date"
                                                    id="start_date" name="start_date" aria-label="Start Date">
                                                <span class="input-group-text">{{ __('to') }}</span>
                                                <input type="date" class="form-control" placeholder="End Date"
                                                    id="end_date" name="end_date" aria-label="End Date">
                                            </div>
                                        </div>
                                        <div class="col-auto mb-25">
                                            <button type="button" class="default-btn theme-btn-purple w-auto"
                                                id="searchBtn" title="{{ __('Search') }}">{{ __('Search') }}</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="row g-3 mb-25">
                                <div class="col-md-6 col-xl-3">
                                    <div class="report-summary-card">
                                        <p class="report-summary-label">{{ __('Paid Invoices') }}</p>
                                        <h4 class="mb-1" id="earningInvoiceCount">0</h4>
                                        <span class="report-summary-note">{{ __('Invoices included in the current filters') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <div class="report-summary-card">
                                        <p class="report-summary-label">{{ __('Gross Earnings') }}</p>
                                        <h4 class="mb-1" id="earningGrossTotal">{{ currencyPrice(0) }}</h4>
                                        <span class="report-summary-note">{{ __('Total paid invoice amount') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <div class="report-summary-card">
                                        <p class="report-summary-label">{{ __('Tax Collected') }}</p>
                                        <h4 class="mb-1" id="earningTaxTotal">{{ currencyPrice(0) }}</h4>
                                        <span class="report-summary-note">{{ __('Tax included in paid invoices') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <div class="report-summary-card">
                                        <p class="report-summary-label">{{ __('Net Earnings') }}</p>
                                        <h4 class="mb-1" id="earningNetTotal">{{ currencyPrice(0) }}</h4>
                                        <span class="report-summary-note">{{ __('Gross total minus collected tax') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="notice-board-table-area">
                            <div class="bg-off-white theme-border radius-4 p-25">
                                <table id="allReportEarningDataTable"
                                    class="table bg-off-white aaa theme-border p-20 dt-responsive">
                                    <thead>
                                        <tr>
                                            <th>{{ __('SL') }}</th>
                                            <th class="text-center" data-priority="1">{{ __('Invoice') }}</th>
                                            <th class="text-center">{{ __('Invoice Type') }}</th>
                                            <th class="text-center">{{ __('Property') }}</th>
                                            <th class="text-center">{{ __('Unit') }}</th>
                                            <th class="text-center">{{ __('Date') }}</th>
                                            <th class="text-center">{{ __('Gateway') }}</th>
                                            <th class="text-center">{{ __('Tax') }}</th>
                                            <th class="text-end">{{ __('Amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th colspan="7"></th>
                                            <th></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" id="earningReportRoute" value="{{ route('owner.reports.earning') }}">
    <input type="hidden" id="getPropertyUnitsRoute" value="{{ route('owner.property.getPropertyUnits') }}">
    <input type="hidden" id="allTotal" value="{{ __('All Total') }}">
    <input type="hidden" id="pageTotal" value="{{ __('Page Total') }}">
@endsection
@push('style')
    @include('common.layouts.datatable-style')
    <style>
        .report-summary-card {
            background: #f8fbff;
            border: 1px solid rgba(54, 134, 252, 0.10);
            border-radius: 18px;
            padding: 18px 20px;
            height: 100%;
        }

        .report-summary-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
            margin-bottom: 8px;
        }

        .report-summary-card h4 {
            color: #0f172a;
            font-weight: 800;
        }

        .report-summary-note {
            color: #64748b;
            font-size: 13px;
        }
    </style>
@endpush
@push('script')
    @include('common.layouts.datatable-script')
    <script src="{{ asset('assets/js/custom/report-earning.js') }}"></script>
@endpush
