<?php

namespace App\Services\SmsMail;

use App\Mail\CustomizeMail;
use App\Mail\CustomMail;
use App\Mail\InvoiceMail;
use App\Mail\ReminderMail;
use App\Mail\SignUpMail;
use App\Mail\SubscriptionSuccessMail;
use App\Mail\ThankYouMail;
use App\Mail\UserEmailVerification;
use App\Mail\WelcomeMail;
use App\Models\EmailTemplate;
use App\Models\MailHistory;
use App\Traits\ResponseTrait;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MailService
{
    use ResponseTrait;

    private static function isMailEnabled(): bool
    {
        return env('MAIL_STATUS', 0) == 1 && env('MAIL_USERNAME');
    }

    private static function resolveOwnerUserId($ownerUserId = null): int
    {
        if (!is_null($ownerUserId)) {
            return (int) $ownerUserId;
        }

        try {
            if (Auth::check()) {
                if (Auth::user()->role == USER_ROLE_OWNER) {
                    return (int) Auth::id();
                }

                return (int) (Auth::user()->owner_user_id ?? Auth::id());
            }
        } catch (Exception $e) {
            Log::channel('sms-mail')->info($e->getMessage());
        }

        return 0;
    }

    private static function sendViaMailable($emails = [], $subject = null, $message = null, $ownerUserId = null, $mailableClass = null, $extraDetails = [])
    {
        if (!self::isMailEnabled()) {
            return __('Smtp setting not enabled');
        }

        if (!count($emails)) {
            return __('No email found');
        }

        $resolvedOwnerUserId = self::resolveOwnerUserId($ownerUserId);
        foreach ($emails as $key => $email) {
            try {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Email ' . $email . ' is not valid');
                }

                $details = array_merge([
                    'subject' => $subject,
                    'message' => $message,
                    'email' => $email,
                ], $extraDetails);

                Mail::to($email)->send(new $mailableClass($details));
                Log::channel('sms-mail')->info('email : ' . $email . ', subject : ' . $subject . ', message : ' . $message . 'key : ' . $key . ', date : ' . date('d-m-Y'));
                self::historyStore($resolvedOwnerUserId, $email, $subject, $message, SMS_STATUS_DELIVERED);
            } catch (Exception $e) {
                Log::channel('sms-mail')->info($e->getMessage());
                self::historyStore($resolvedOwnerUserId, $email, $subject, $message, SMS_STATUS_FAILED, $e->getMessage());
            }
        }

        return 'success';
    }

    public static function getActiveTemplate($ownerUserId, $category)
    {
        return EmailTemplate::where('owner_user_id', $ownerUserId)
            ->where('category', $category)
            ->where('status', ACTIVE)
            ->first();
    }

    public function getAllDataByOwnerId()
    {
        $histories = MailHistory::query()->where('owner_user_id', getOwnerUserId());

        return datatables($histories)
            ->addIndexColumn()
            ->addColumn('date', function ($history) {
                return date('Y-m-d', strtotime($history->date));
            })
            ->addColumn('message', function ($history) {
                return Str::limit($history->message, 40, '...');
            })
            ->addColumn('email', function ($history) {
                return $history->email;
            })
            ->addColumn('status', function ($history) {
                if ($history->status == MAIL_STATUS_DELIVERED) {
                    return '<div class="status-btn status-btn-blue font-13 radius-4">Delivered</div>';
                } else {
                    return '<div class="status-btn status-btn-orange font-13 radius-4" title="' . $history->error . '">Failed</div>';
                }
            })
            ->rawColumns(['date', 'message', 'email', 'status'])
            ->make(true);
    }

    public static function sendMail($emails = [], $subject = null, $message = null, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, CustomMail::class);
    }

    public static function sendSignUpMail($emails = [], $subject = null, $message = null, $ownerUserId = null, $password = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, SignUpMail::class, [
            'email' => isset($emails[0]) ? $emails[0] : null,
            'password' => $password,
        ]);
    }

    public static function sendWelcomeMail($emails = [], $subject = null, $message = null, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, WelcomeMail::class);
    }

    public static function sendUserEmailVerificationMail($emails = [], $subject = null, $message = null, $user = null, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, UserEmailVerification::class, [
            'user' => $user,
        ]);
    }

    public static function sendReminderMail($emails = [], $subject = null, $message = null, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, ReminderMail::class);
    }

    public static function sendSubscriptionSuccessMail($emails = [], $subject = null, $message = null, $ownerUserId, $title = null, $method = null, $status = null, $amount = 0, $duration = 30)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, SubscriptionSuccessMail::class, [
            'title' => $title,
            'method' => $method,
            'status' => $status,
            'amount' => $amount,
            'duration' => $duration,
        ]);
    }

    public static function sendInvoiceMail($emails = [], $subject = null, $message = null, $ownerUserId, $title = null, $amount = 0, $dueDate = null, $month = null, $invoiceNo = null, $status)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, InvoiceMail::class, [
            'title' => $title,
            'amount' => $amount,
            'dueDate' => $dueDate,
            'month' => $month,
            'invoiceNo' => $invoiceNo,
            'status' => $status,
        ]);
    }

    public static function sendContactThankYouMail($emails = [], $subject = null, $message = null, $title = null, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $message, $ownerUserId, ThankYouMail::class, [
            'title' => $title,
        ]);
    }

    public static function sendCustomizeMail($emails, $subject, $content, $ownerUserId = null)
    {
        return self::sendViaMailable($emails, $subject, $content, $ownerUserId, CustomizeMail::class, [
            'content' => $content,
        ]);
    }

    public static function historyStore($ownerUserId, $email, $subject, $message, $status, $error = null)
    {
        $history = new MailHistory();
        $history->owner_user_id = self::resolveOwnerUserId($ownerUserId);
        $history->host = env('MAIL_HOST');
        $history->email = $email;
        $history->subject = $subject;
        $history->message = is_string($message) ? $message : json_encode($message);
        $history->status = $status;
        $history->date = now();
        $history->error = $error;
        $history->save();
    }
}
