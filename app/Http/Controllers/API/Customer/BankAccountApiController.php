<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankAccountApiController extends Controller
{
    /**
     * Get user's refund bank account and UPI details
     */
    public function getRefundDetails(Request $request)
    {
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $bank_details = null;
        if ($user->refund_bank_details) {
            $bank_details = json_decode($user->refund_bank_details, true);
        }

        $data = [
            'bank_details' => $bank_details,
            'upi_id' => $user->refund_upi_id ?? null,
        ];

        return CommonHelper::responseSuccessWithData("Refund details retrieved successfully.", $data);
    }

    /**
     * Add or update bank account details for refunds
     */
    public function saveBankDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'account_holder_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'ifsc_code' => 'required|string|max:20|regex:/^[A-Z]{4}0[A-Z0-9]{6}$/',
            'bank_name' => 'required|string|max:100',
        ], [
            'account_holder_name.required' => 'Account holder name is required.',
            'account_number.required' => 'Account number is required.',
            'ifsc_code.required' => 'IFSC code is required.',
            'ifsc_code.regex' => 'Invalid IFSC code format. Format: ABCD0123456',
            'bank_name.required' => 'Bank name is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $bank_details = [
            'account_holder_name' => $request->account_holder_name,
            'account_number' => $request->account_number,
            'ifsc_code' => strtoupper($request->ifsc_code),
            'bank_name' => $request->bank_name,
        ];

        $user->refund_bank_details = json_encode($bank_details);
        $user->save();

        return CommonHelper::responseSuccessWithData("Bank account details saved successfully.", [
            'bank_details' => $bank_details
        ]);
    }

    /**
     * Add or update UPI ID for refunds
     */
    public function saveUpiId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'upi_id' => 'required|string|max:100|regex:/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/',
        ], [
            'upi_id.required' => 'UPI ID is required.',
            'upi_id.regex' => 'Invalid UPI ID format. Format: example@paytm',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $user->refund_upi_id = $request->upi_id;
        $user->save();

        return CommonHelper::responseSuccessWithData("UPI ID saved successfully.", [
            'upi_id' => $user->refund_upi_id
        ]);
    }

    /**
     * Delete bank account details
     */
    public function deleteBankDetails(Request $request)
    {
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $user->refund_bank_details = null;
        $user->save();

        return CommonHelper::responseSuccess("Bank account details deleted successfully.");
    }

    /**
     * Delete UPI ID
     */
    public function deleteUpiId(Request $request)
    {
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $user->refund_upi_id = null;
        $user->save();

        return CommonHelper::responseSuccess("UPI ID deleted successfully.");
    }
}
