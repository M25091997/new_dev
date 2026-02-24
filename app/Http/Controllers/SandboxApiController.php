<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SandboxApiController extends Controller
{
    private $baseUrl = 'https://api.sandbox.co.in';
    private $apiKey;
    private $apiSecret;
    private $apiVersion = '2.0';

    public function __construct()
    {
        $this->apiKey = env('SANDBOX_API_KEY') ?: env('CO_IN_API_KEY');
        $this->apiSecret = env('SANDBOX_API_SECRET') ?: env('CO_IN_API_SECRET');
        
        // Debug: Log if environment variables are missing
        if (empty($this->apiKey) || empty($this->apiSecret)) {
            Log::error('Co.in API - Missing environment variables. API Key: ' . ($this->apiKey ? 'Set' : 'Missing') . ', API Secret: ' . ($this->apiSecret ? 'Set' : 'Missing'));
        }
    }

    /**
     * Get access token from sandbox API (Internal use only)
     */
    private function getAccessToken(): string|false
    {
        // Check if environment variables are set
        if (empty($this->apiKey) || empty($this->apiSecret)) {
            Log::error('Co.in API - Environment variables not configured. Please add SANDBOX_API_KEY and SANDBOX_API_SECRET to .env file');
            return false;
        }

        try {
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for development
                'timeout' => 30
            ])->withHeaders([
                'accept' => 'application/json',
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'x-api-version' => $this->apiVersion,
            ])->post($this->baseUrl . '/authenticate');

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Co.in API - Access token obtained successfully');
                return $data['data']['access_token'];
            } else {
                Log::error('Co.in API - Failed to get access token. Status: ' . $response->status() . ', Body: ' . $response->body());
                return false;
            }
        } catch (Exception $e) {
            Log::error('Co.in API - Get Access Token Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send OTP for Aadhar verification
     */
    public function sendAadharOtp(Request $request): JsonResponse
    {
        $request->validate([
            'aadhaar_number' => 'required|string|size:12'
        ]);

        // Get access token internally
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to authenticate with sandbox API'
            ], 500);
        }

        try {
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for development
                'timeout' => 30
            ])->withHeaders([
                'accept' => 'application/json',
                'authorization' => $accessToken,
                'content-type' => 'application/json',
                'x-api-key' => $this->apiKey,
                'x-api-version' => $this->apiVersion,
            ])->post($this->baseUrl . '/kyc/aadhaar/okyc/otp', [
                '@entity' => 'in.co.sandbox.kyc.aadhaar.okyc.otp.request',
                'aadhaar_number' => $request->aadhaar_number,
                'consent' => 'y',
                'reason' => 'For KYC'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success' => true,
                    'data' => $data,
                    'message' => 'OTP sent successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send OTP',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (Exception $e) {
            Log::error('Sandbox API - Send Aadhar OTP Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify OTP for Aadhar verification
     */
    public function verifyAadharOtp(Request $request): JsonResponse
    {
        // Convert reference_id to string if it's a number
        $referenceId = (string) $request->reference_id;
        $otp = (string) $request->otp;
        
        // Debug logging
        Log::info('Verify OTP - Received data:', [
            'reference_id_raw' => $request->reference_id,
            'reference_id_converted' => $referenceId,
            'otp_raw' => $request->otp,
            'otp_converted' => $otp
        ]);
        
        $request->validate([
            'reference_id' => 'required',
            'otp' => 'required'
        ]);

        // Get access token internally
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to authenticate with sandbox API'
            ], 500);
        }

        try {
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for development
                'timeout' => 30
            ])->withHeaders([
                'accept' => 'application/json',
                'authorization' => $accessToken,
                'content-type' => 'application/json',
                'x-api-key' => $this->apiKey,
                'x-api-version' => $this->apiVersion,
            ])->post($this->baseUrl . '/kyc/aadhaar/okyc/otp/verify', [
                '@entity' => 'in.co.sandbox.kyc.aadhaar.okyc.request',
                'reference_id' => $referenceId,
                'otp' => $otp
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success' => true,
                    'data' => $data,
                    'message' => 'OTP verified successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to verify OTP',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (Exception $e) {
            Log::error('Sandbox API - Verify Aadhar OTP Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Combined Aadhar verification flow (get token, send OTP, verify OTP)
     */
    public function aadharVerificationFlow(Request $request): JsonResponse
    {
        $request->validate([
            'aadhaar_number' => 'required|string|size:12',
            'otp' => 'required|string'
        ]);

        try {
            // Step 1: Get access token internally
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to authenticate with sandbox API'
                ], 500);
            }

            // Step 2: Send OTP
            $otpRequest = new Request([
                'aadhaar_number' => $request->aadhaar_number
            ]);
            $otpResponse = $this->sendAadharOtp($otpRequest);
            if (!$otpResponse->getData()->success) {
                return $otpResponse;
            }
            $referenceId = $otpResponse->getData()->data->data->reference_id;

            // Step 3: Verify OTP
            $verifyRequest = new Request([
                'reference_id' => $referenceId,
                'otp' => $request->otp
            ]);
            $verifyResponse = $this->verifyAadharOtp($verifyRequest);

            return $verifyResponse;

        } catch (Exception $e) {
            Log::error('Sandbox API - Aadhar Verification Flow Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check sandbox API configuration
     */
    public function checkConfiguration(): JsonResponse
    {
        $config = [
            'api_key_set' => !empty($this->apiKey),
            'api_secret_set' => !empty($this->apiSecret),
            'base_url' => $this->baseUrl,
            'api_version' => $this->apiVersion
        ];

        if (!$config['api_key_set'] || !$config['api_secret_set']) {
            return response()->json([
                'success' => false,
                'message' => 'Sandbox API configuration incomplete',
                'config' => $config,
                'instructions' => 'Please add the following to your .env file:',
                'required_vars' => [
                    'SANDBOX_API_KEY=key_test_83b056df2e0b41008afac02e3532aa27',
                    'SANDBOX_API_SECRET=secret_test_5750c65ddd12454ab28790bdcbaf8740',
                    'SANDBOX_API_VERSION=2.0',
                    'SANDBOX_BASE_URL=https://api.sandbox.co.in'
                ]
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sandbox API configuration is complete',
            'config' => $config
        ]);
    }
}
