<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class VerificationApiController extends Controller
{
    public function aadharSendOtp(Request $request)
    {
        $request->validate([
            'aadhaar_number' => 'required|string|size:12',
        ]);
        
        try {
            $aadhaar_number = $request->aadhaar_number;
            $api_endpoint = 'https://api.cashfree.com/verification/offline-aadhaar/otp';
            $headers = [
                'Content-Type' => 'application/json',
                'x-client-id' => env('CASHFREE_VERIFICATION_API_KEY'),
                'x-client-secret' => env('CASHFREE_VERIFICATION_API_SECRET'),
            ];

            $httpClient = Http::withHeaders($headers);
            
            // Disable SSL verification only in local environment
            if (app()->environment('local')) {
                $httpClient = $httpClient->withOptions(['verify' => false]);
            }
            
            $response = $httpClient->post($api_endpoint, [
                'aadhaar_number' => $aadhaar_number,
            ]);
            if($response->json()['status'] == 'SUCCESS')
            {
                return response()->json([
                    'status' => 'success',
                    'message' => 'OTP sent successfully',
                    'ref_id' => $response->json()['ref_id'],
                ]);
            }
            return response()->json([
                'status' => 'error',
                'message' => $response->json()['message'] ?? 'Failed to send OTP',
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong',
            ], 500);
        }
    }

    public function aadharVerifyOtp(Request $request)
    {
        $request->validate([
            'aadhaar_number' => 'required|string|size:12',
            'otp' => 'required|string|size:6',
            'ref_id' => 'required|string',
        ]);

       
        try {
        $aadhaar_number = $request->aadhaar_number;
        $otp = $request->otp;
        $ref_id = $request->ref_id;
        $api_endpoint = 'https://api.cashfree.com/verification/offline-aadhaar/verify';
        $headers = [
            'Content-Type' => 'application/json',
            'x-client-id' => env('CASHFREE_VERIFICATION_API_KEY'),
            'x-client-secret' => env('CASHFREE_VERIFICATION_API_SECRET'),
        ];

        $httpClient = Http::withHeaders($headers);
        
        // Disable SSL verification only in local environment
        if (app()->environment('local')) {
            $httpClient = $httpClient->withOptions(['verify' => false]);
        }
        
        $response = $httpClient->post($api_endpoint, [
            'aadhaar_number' => $aadhaar_number,
            'otp' => $otp,
            'ref_id' => $ref_id,
        ]);

        // save response in file with name aadhar_[Number].json and save in storage/app/public/aadhar_verification
        try {
            $file_name = 'aadhar_'.$aadhaar_number.'.json';
            $file_path = Storage::disk('public')->put('aadhar_verification/'.$file_name, json_encode($response->json()));
        } catch (\Exception $e) {
            // Log the error but don't fail the verification
            \Log::error('Failed to save Aadhar verification file: ' . $e->getMessage());
        }
        if($response->json()['status'] == 'VALID')
        {
            
            return response()->json([
                'status' => 'success',
                'message' => 'OTP verified successfully',
                'data' => $response->json(),
            ]);
        }
        return response()->json([
            'status' => 'error',
            'message' => 'OTP verification failed',
        ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong',
            ], 500);
        }
    }
}