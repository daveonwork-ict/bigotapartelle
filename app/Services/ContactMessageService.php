<?php

namespace App\Services;

use App\Models\Message;
use App\Services\SmsMail\MailService;
use App\Traits\ResponseTrait;
use Exception;
use Illuminate\Support\Facades\DB;

class ContactMessageService
{
    use ResponseTrait;
    public function getAllData()
    {
        $messages = Message::query();

        return datatables($messages)
            ->addIndexColumn()
            ->addColumn('name', function ($message) {
                return $message->first_name . ' ' . $message->last_name;
            })
            ->addColumn('email', function ($message) {
                return $message->email;
            })
            ->addColumn('phone', function ($message) {
                return $message->phone;
            })
            ->addColumn('status', function ($message) {
                if ($message->reply != null) {
                    return '<div class="status-btn status-btn-green font-13 radius-4">Replied</div>';
                } elseif ($message->is_view == ACTIVE) {
                    return '<div class="status-btn status-btn-green font-13 radius-4">Viewed</div>';
                } else {
                    return '<div class="status-btn status-btn-orange font-13 radius-4">New</div>';
                }
            })
            ->addColumn('action', function ($message) {
                return '<div class="tbl-action-btns d-inline-flex">
                    <button type="button" class="p-1 tbl-action-btn reply" data-id="' . $message->id . '" title="' . __('reply') . '"><span class="iconify" data-icon="bi:reply"></span></button>
                </div>';
            })
            ->rawColumns(['name', 'status', 'action'])
            ->make(true);
    }

    public function getInfo($id)
    {
        return Message::findOrFail($id);
    }

    public function reply($request)
    {
        DB::beginTransaction();
        try {
            $message = Message::findOrFail($request->id);
            $message->reply = $request->reply;
            $message->save();

            $sendMail = MailService::sendMail([$message->email], $message->subject, $request->reply, 0);
            if ($sendMail !== 'success') {
                throw new Exception($sendMail);
            }
            DB::commit();
            $message = __(REPLIED_SUCCESSFULLY);
            return $this->success([], $message);
        } catch (Exception $e) {
            DB::rollBack();
            $message = getErrorMessage($e, $e->getMessage());
            return $this->error([],  $message);
        }
    }
}
