<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Bank;
use App\Services\SmsMail\MailService;
use App\Models\Currency;
use App\Models\FileManager;
use App\Models\Gateway;
use App\Models\GatewayCurrency;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Payment\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\Helper\addNotification;

class PaymentController extends Controller
{
    public function checkout(CheckoutRequest $request)
    {
        $invoice = Invoice::where('owner_user_id', auth()->user()->owner_user_id)->where('tenant_id', auth()->user()->tenant->id)->findOrFail($request->invoice_id);

        $existingOrder = null;
        if (!empty($invoice->order_id)) {
            $existingOrder = Order::find($invoice->order_id);
        }

        if ($invoice->status == INVOICE_STATUS_PAID || ($existingOrder && $existingOrder->payment_status == INVOICE_STATUS_PAID)) {
            return redirect()->route('tenant.invoice.index')->with('error', __('This invoice is already paid.'));
        }

        if ($existingOrder && $existingOrder->payment_status == INVOICE_STATUS_PENDING) {
            return redirect()->route('tenant.invoice.index')->with('error', __('Your previous payment request is pending approval.'));
        }

        $gateway = Gateway::where(['owner_user_id' => auth()->user()->owner_user_id, 'slug' => $request->gateway, 'status' => ACTIVE])->firstOrFail();
        $gatewayCurrency = GatewayCurrency::where(['owner_user_id' => auth()->user()->owner_user_id, 'gateway_id' => $gateway->id, 'currency' => $request->currency])->firstOrFail();
        if ($gateway->slug == 'bank') {
            DB::beginTransaction();
            try {
                $bank = Bank::where(['gateway_id' => $gateway->id, 'id' => $request->bank_id])->firstOrFail();
                $bank_id = $bank->id;
                $bank_name = $bank->name;
                $bank_account_number = $bank->bank_account_number;
                $deposit_by = $request->deposit_by;
                $deposit_slip_id = null;
                if ($request->hasFile('bank_slip')) {
                    /*File Manager Call upload for Thumbnail Image*/

                    $newFile = new FileManager();
                    $upload = $newFile->upload('Order', $request->bank_slip);

                    if ($upload['status']) {
                        $deposit_slip_id = $upload['file']->id;
                        $upload['file']->origin_type = "App\Models\Order";
                        $upload['file']->save();
                    } else {
                        throw new Exception($upload['message']);
                    }
                    /*End*/
                } else {
                    throw new Exception('The Bank slip is required');
                }
                $order = $this->placeOrder($invoice, $gateway, $gatewayCurrency, $bank_id, $bank_name, $bank_account_number, $deposit_by, $deposit_slip_id, null); // new order create
                $order->deposit_slip_id = $deposit_slip_id;
                $order->save();
                $invoice->order_id = $order->id;
                $invoice->save();
                DB::commit();
                if (getOption('send_email_status', 0) == ACTIVE) {
                    try {
                        $ownerUserId = $invoice->owner_user_id;
                        $ownerEmail = $invoice->owner ? $invoice->owner->email : null;
                        if ($ownerEmail) {
                            $mailSvc = new MailService();
                            $tmpl = MailService::getActiveTemplate($ownerUserId, EMAIL_TEMPLATE_PAYMENT_RECEIVED);
                            if ($tmpl) {
                                $vars = [
                                    '{{amount}}' => $invoice->amount,
                                    '{{due_date}}' => $invoice->due_date,
                                    '{{month}}' => $invoice->month,
                                    '{{invoice_no}}' => $invoice->invoice_no,
                                    '{{app_name}}' => getOption('app_name'),
                                ];
                                $mailSvc->sendCustomizeMail([$ownerEmail], $tmpl->subject, getEmailTemplate($tmpl->body, $vars), $ownerUserId);
                            } else {
                                $mailSvc->sendInvoiceMail([$ownerEmail], __('New Bank Payment Received') . ' - ' . $invoice->invoice_no, __('A tenant has submitted a bank payment. Please review and approve.'), $ownerUserId, $invoice->name, $invoice->amount, $invoice->due_date, $invoice->month, $invoice->invoice_no, __('Pending Approval'));
                            }
                        }
                    } catch (\Exception $ignored) {}
                }
                return redirect()->route('tenant.invoice.index')->with('success', __('Bank Details Sent Successfully! Wait for approval'));
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->route('tenant.invoice.index')->with('error', __('Payment Failed!'));
            }
        } elseif ($gateway->slug == 'gcash') {
            DB::beginTransaction();
            try {
                $deposit_slip_id = null;
                if ($request->hasFile('bank_slip')) {
                    $newFile = new FileManager();
                    $upload = $newFile->upload('Order', $request->bank_slip);

                    if ($upload['status']) {
                        $deposit_slip_id = $upload['file']->id;
                        $upload['file']->origin_type = "App\\Models\\Order";
                        $upload['file']->save();
                    } else {
                        throw new Exception($upload['message']);
                    }
                } else {
                    throw new Exception('The payment screenshot is required');
                }

                $order = $this->placeOrder(
                    $invoice,
                    $gateway,
                    $gatewayCurrency,
                    null,
                    'GCash',
                    null,
                    $request->deposit_by,
                    $deposit_slip_id,
                    $request->reference_id
                );

                $invoice->order_id = $order->id;
                $invoice->save();
                DB::commit();
                if (getOption('send_email_status', 0) == ACTIVE) {
                    try {
                        $ownerUserId = $invoice->owner_user_id;
                        $ownerEmail = $invoice->owner ? $invoice->owner->email : null;
                        if ($ownerEmail) {
                            $mailSvc = new MailService();
                            $tmpl = MailService::getActiveTemplate($ownerUserId, EMAIL_TEMPLATE_PAYMENT_RECEIVED);
                            if ($tmpl) {
                                $vars = [
                                    '{{amount}}' => $invoice->amount,
                                    '{{due_date}}' => $invoice->due_date,
                                    '{{month}}' => $invoice->month,
                                    '{{invoice_no}}' => $invoice->invoice_no,
                                    '{{app_name}}' => getOption('app_name'),
                                ];
                                $mailSvc->sendCustomizeMail([$ownerEmail], $tmpl->subject, getEmailTemplate($tmpl->body, $vars), $ownerUserId);
                            } else {
                                $mailSvc->sendInvoiceMail([$ownerEmail], __('New GCash Payment Received') . ' - ' . $invoice->invoice_no, __('A tenant has submitted a GCash payment. Please review and approve.'), $ownerUserId, $invoice->name, $invoice->amount, $invoice->due_date, $invoice->month, $invoice->invoice_no, __('Pending Approval'));
                            }
                        }
                    } catch (\Exception $ignored) {}
                }
                return redirect()->route('tenant.invoice.index')->with('success', __('GCash payment request sent successfully! Wait for approval'));
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->route('tenant.invoice.index')->with('error', __('Payment Failed!'));
            }
        } elseif ($gateway->slug == 'cash') {
            $order = $this->placeOrder($invoice, $gateway, $gatewayCurrency); // new order create
            $invoice->order_id = $order->id;
            $invoice->save();
            if (getOption('send_email_status', 0) == ACTIVE) {
                try {
                    $ownerUserId = $invoice->owner_user_id;
                    $ownerEmail = $invoice->owner ? $invoice->owner->email : null;
                    if ($ownerEmail) {
                        $mailSvc = new MailService();
                        $tmpl = MailService::getActiveTemplate($ownerUserId, EMAIL_TEMPLATE_PAYMENT_RECEIVED);
                        if ($tmpl) {
                            $vars = [
                                '{{amount}}' => $invoice->amount,
                                '{{due_date}}' => $invoice->due_date,
                                '{{month}}' => $invoice->month,
                                '{{invoice_no}}' => $invoice->invoice_no,
                                '{{app_name}}' => getOption('app_name'),
                            ];
                            $mailSvc->sendCustomizeMail([$ownerEmail], $tmpl->subject, getEmailTemplate($tmpl->body, $vars), $ownerUserId);
                        } else {
                            $mailSvc->sendInvoiceMail([$ownerEmail], __('New Cash Payment Received') . ' - ' . $invoice->invoice_no, __('A tenant has submitted a cash payment. Please review and approve.'), $ownerUserId, $invoice->name, $invoice->amount, $invoice->due_date, $invoice->month, $invoice->invoice_no, __('Pending Approval'));
                        }
                    }
                } catch (\Exception $ignored) {}
            }
            return redirect()->route('tenant.invoice.index')->with('success', __('Cash Payment Request Sent Successfully! Wait for approval'));
        } else {
            $order = $this->placeOrder($invoice, $gateway, $gatewayCurrency); // new order create
        }

        $invoice->order_id = $order->id;
        $invoice->save();


        $object = [
            'id' => $order->id,
            'callback_url' => route('payment.verify'),
            'cancel_url' => route('payment.failed'),
            'currency' => $gatewayCurrency->currency
        ];

        $payment = new Payment($gateway->slug, $object);
        $responseData = $payment->makePayment($order->total);
        if ($responseData['success']) {
            $order->payment_id = $responseData['payment_id'];
            $order->save();
            return redirect($responseData['redirect_url']);
        } else {
            return redirect()->back()->with('error', $responseData['message']);
        }
    }

    public function placeOrder($invoice, $gateway, $gatewayCurrency, $bank_id = null, $bank_name = null, $bank_account_number = null, $deposit_by = null, $deposit_slip_id = null, $reference_id = null)
    {
        $totalAmount = $invoice->amount;
        if ($invoice->due_date < date('Y-m-d')) {
            $totalAmount += $invoice->late_fee;
        }
        return Order::create([
            'user_id' => auth()->id(),
            'invoice_id' => $invoice->id,
            'amount' => $invoice->amount,
            'system_currency' => Currency::where('current_currency', ACTIVE)->first()->currency_code,
            'gateway_id' => $gateway->id,
            'gateway_currency' => $gatewayCurrency->currency,
            'conversion_rate' => $gatewayCurrency->conversion_rate,
            'subtotal' => $invoice->amount,
            'total' => $totalAmount,
            'transaction_amount' => $totalAmount * $gatewayCurrency->conversion_rate,
            'payment_status' => INVOICE_STATUS_PENDING,
            'bank_id' => $bank_id,
            'bank_name' => $bank_name,
            'bank_account_number' => $bank_account_number,
            'deposit_by' => $deposit_by,
            'deposit_slip_id' => $deposit_slip_id,
            'reference_id' => $reference_id
        ]);
    }

    public function verify(Request $request)
    {
        $order_id = $request->get('id', '');
        $payerId = $request->get('PayerID', NULL);
        $payment_id = $request->get('payment_id', NULL);

        $order = Order::findOrFail($order_id);
        if ($order->payment_status == INVOICE_STATUS_PAID) {
            return redirect()->route('tenant.invoice.index')->with('error', __('Your order has been paid!'));
        }

        $gateway = Gateway::find($order->gateway_id);
        DB::beginTransaction();
        try {
            if ($order->gateway_id == $gateway->id && $gateway->slug == MERCADOPAGO) {
                $order->payment_id = $payment_id;
                $order->save();
            }

            $payment_id = $order->payment_id;

            $gatewayBasePayment = new Payment($gateway->slug, ['currency' => $order->gateway_currency]);
            $payment_data = $gatewayBasePayment->paymentConfirmation($payment_id, $payerId);

            if ($payment_data['success']) {
                if ($payment_data['data']['payment_status'] == 'success') {
                    $order->payment_status = INVOICE_STATUS_PAID;
                    $order->save();
                    $invoice = Invoice::find($order->invoice_id);
                    $invoice->status = INVOICE_STATUS_PAID;
                    $invoice->order_id = $order->id;
                    $invoice->save();
                    DB::commit();
                    if (getOption('send_email_status', 0) == ACTIVE) {
                        try {
                            $tenantEmail = $invoice->tenant->user->email ?? null;
                            if ($tenantEmail) {
                                $ownerUserId = $invoice->owner_user_id;
                                $mailSvc = new MailService();
                                $tmpl = MailService::getActiveTemplate($ownerUserId, EMAIL_TEMPLATE_PAYMENT_CONFIRMATION);
                                if ($tmpl) {
                                    $vars = [
                                        '{{amount}}' => $invoice->amount,
                                        '{{due_date}}' => $invoice->due_date,
                                        '{{month}}' => $invoice->month,
                                        '{{invoice_no}}' => $invoice->invoice_no,
                                        '{{app_name}}' => getOption('app_name'),
                                    ];
                                    $mailSvc->sendCustomizeMail([$tenantEmail], $tmpl->subject, getEmailTemplate($tmpl->body, $vars), $ownerUserId);
                                } else {
                                    $mailSvc->sendInvoiceMail([$tenantEmail], __('Payment Confirmed') . ' - ' . $invoice->invoice_no, __('Your payment has been confirmed. Thank you!'), $ownerUserId, $invoice->name, $invoice->amount, $invoice->due_date, $invoice->month, $invoice->invoice_no, __('Paid'));
                                }
                            }
                        } catch (\Exception $ignored) {}
                    }
                    // Bell notification for owner (online payment)
                    addNotification(
                        __('New Payment Submitted'),
                        __('A tenant has submitted a payment for invoice #: ') . $invoice->invoice_no,
                        null,
                        null,
                        $invoice->owner_user_id,
                        $invoice->tenant->user->id ?? null
                    );
                    // Bell notification for tenant (online payment)
                    addNotification(
                        __('Payment Successful'),
                        __('Your payment for invoice #: ') . $invoice->invoice_no . __(' has been received.'),
                        null,
                        null,
                        $invoice->tenant->user->id ?? null,
                        $invoice->owner_user_id
                    );
                    // Bell notification for tenant (manual payment)
                    addNotification(
                        __('Payment Submitted'),
                        __('Your payment for invoice #: ') . $invoice->invoice_no . __(' is pending approval.'),
                        null,
                        null,
                        $invoice->tenant->user->id ?? null,
                        $invoice->owner_user_id
                    );
                    return redirect()->route('tenant.invoice.index')->with('success', __('Payment Successful!'));
                }
            } else {
                return redirect()->route('tenant.invoice.index')->with('error', __('Payment Failed!'));
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('tenant.invoice.index')->with('error', __('Payment Failed!'));
        }
    }

    public function failed(Request $request)
    {
        return redirect()->route('tenant.invoice.index')->with('error', __('Payment Failed!'));
    }

    public function verifyRedirect($type = 'error')
    {
        $data['type'] = $type;
        if ($type == 'success') {
            $data['message'] = __('Payment Successful!');
        } else {
            $data['message'] = __('Payment Failed!');
        }
        return view('common.verify-redirect', $data);
    }
}
