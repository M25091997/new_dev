<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class IDFYVerificationController extends Controller
{
    /**
     * Create verification task for any IDFY service
     */
    public function createTask(Request $request)
    {
        // Detect verification type from route
        $verificationType = $this->detectVerificationType($request);
        
        // Route to specific verification method based on type
        switch ($verificationType) {
            case 'gst':
                return $this->createGSTTask($request);
            case 'driving_license':
                return $this->createDrivingLicenseTask($request);
            case 'aadhar':
                return $this->createAadharTask($request);
            case 'pan':
                return $this->createPANTask($request);
            case 'bank_account':
                return $this->createBankAccountTask($request);
            case 'rc':
                return $this->createRCTask($request);
            default:
                return response()->json([
                    'status' => 'error',
                    'message' => 'Verification type not implemented yet'
                ], 400);
        }
    }

    /**
     * Detect verification type from request route
     */
    private function detectVerificationType(Request $request)
    {
        $path = $request->path();
        
        if (strpos($path, 'gst-verification') !== false) {
            return 'gst';
        } elseif (strpos($path, 'driving-licenses') !== false) {
            return 'driving_license';
        } elseif (strpos($path, 'aadhar') !== false) {
            return 'aadhar';
        } elseif (strpos($path, 'pan') !== false) {
            return 'pan';
        } elseif (strpos($path, 'bank-account') !== false) {
            return 'bank_account';
        } elseif (strpos($path, 'rc') !== false || strpos($path, 'vehicle-registration') !== false) {
            return 'rc';
        }
        
        // Fallback to request parameter if route detection fails
        return $request->input('verification_type', 'gst');
    }

    /**
     * Get verification task result
     */
    public function getTask(Request $request)
    {
        if(!isset($request->request_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please Provide Request ID'
            ], 403);
        }
        
        $requestID = $request->request_id;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        try {
            $body = [
                'request_id' => $requestID,
            ];

            // Sending request to get data from the create task request
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->get("https://eve.idfy.com/v3/tasks", $body);

            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json()
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create GST verification task
     */
    private function createGSTTask(Request $request)
    {
        // Validate the input GST number
        $request->validate([
            'gst_number' => 'required|string|size:15',
        ], [
            'gst_number.required' => 'GST number is required.',
            'gst_number.string' => 'GST number must be a string.',
            'gst_number.size' => 'GST number must be exactly 15 characters.',
        ]);
       
        if(!isset($request->gst_number)) {
            return response()->json([
                'status' => 'error',
                'message' => 'GST Number is Required'
            ], 403);
        }
        
        $gst_number = $request->gst_number;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'gstin' => $gst_number,
                'filing_details' => true,
                'e_invoice_details' => true
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/ind_gst_certificate', $body);

            // Check if the request was successful
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json()
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create Driving License verification task
     */
    private function createDrivingLicenseTask(Request $request)
    {
        // Validate the input driving license number and date of birth
        $request->validate([
            'id_number' => 'required|string|min:10|max:20',
            'date_of_birth' => 'required|date|before:today',
        ], [
            'id_number.required' => 'Driving license number is required.',
            'id_number.string' => 'Driving license number must be a string.',
            'id_number.min' => 'Driving license number must be at least 10 characters.',
            'id_number.max' => 'Driving license number must not exceed 20 characters.',
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.date' => 'Date of birth must be a valid date.',
            'date_of_birth.before' => 'Date of birth must be before today.',
        ]);
       
        if(!isset($request->id_number) || !isset($request->date_of_birth)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Driving License Number and Date of Birth are Required'
            ], 403);
        }
        
        $id_number = $request->id_number;
        $date_of_birth = $request->date_of_birth;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'id_number' => $id_number,
                'date_of_birth' => $date_of_birth,
                'advanced_details' => [
                    'state_info' => true,
                    'age_info' => true
                ]
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/ind_driving_license', $body);

            // Check if the request was successful
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json()
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create Aadhar verification task (placeholder for future implementation)
     */
    private function createAadharTask(Request $request)
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Aadhar verification not implemented yet'
        ], 501);
    }

    /**
     * Create PAN verification task
     */
    private function createPANTask(Request $request)
    {
        // Validate the input PAN number, full name and date of birth
        $request->validate([
            'id_number' => 'required|string|size:10|regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',
            'full_name' => 'required|string|min:2|max:100',
            'dob' => 'required|date|before:today',
        ], [
            'id_number.required' => 'PAN number is required.',
            'id_number.string' => 'PAN number must be a string.',
            'id_number.size' => 'PAN number must be exactly 10 characters.',
            'id_number.regex' => 'PAN number must be in valid format (e.g., ABCDE1234F).',
            'full_name.required' => 'Full name is required.',
            'full_name.string' => 'Full name must be a string.',
            'full_name.min' => 'Full name must be at least 2 characters.',
            'full_name.max' => 'Full name must not exceed 100 characters.',
            'dob.required' => 'Date of birth is required.',
            'dob.date' => 'Date of birth must be a valid date.',
            'dob.before' => 'Date of birth must be before today.',
        ]);
       
        if(!isset($request->id_number) || !isset($request->full_name) || !isset($request->dob)) {
            return response()->json([
                'status' => 'error',
                'message' => 'PAN Number, Full Name and Date of Birth are Required'
            ], 403);
        }
        
        $id_number = $request->id_number;
        $full_name = $request->full_name;
        $dob = $request->dob;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'id_number' => $id_number,
                'full_name' => $full_name,
                'dob' => $dob
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/ind_pan', $body);

            // Check if the request was successful
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json()
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate cache key for bank verification
     */
    private function generateBankVerificationCacheKey($bankAccountNo, $ifscCode)
    {
        // Create a unique cache key based on bank account and IFSC code
        return 'bank_verification_' . md5($bankAccountNo . '_' . $ifscCode);
    }

    /**
     * Create Bank Account verification task
     */
    private function createBankAccountTask(Request $request)
    {
        // Validate the input bank account number and IFSC code
        $request->validate([
            'bank_account_no' => 'required|string|min:9|max:18',
            'bank_ifsc_code' => 'required|string|size:11|regex:/^[A-Z]{4}0[A-Z0-9]{6}$/',
            'nf_verification' => 'sometimes|boolean',
        ], [
            'bank_account_no.required' => 'Bank account number is required.',
            'bank_account_no.string' => 'Bank account number must be a string.',
            'bank_account_no.min' => 'Bank account number must be at least 9 characters.',
            'bank_account_no.max' => 'Bank account number must not exceed 18 characters.',
            'bank_ifsc_code.required' => 'Bank IFSC code is required.',
            'bank_ifsc_code.string' => 'Bank IFSC code must be a string.',
            'bank_ifsc_code.size' => 'Bank IFSC code must be exactly 11 characters.',
            'bank_ifsc_code.regex' => 'Bank IFSC code must be in valid format (e.g., PUNB0038800).',
            'nf_verification.boolean' => 'NF verification must be a boolean value.',
        ]);
       
        if(!isset($request->bank_account_no) || !isset($request->bank_ifsc_code)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bank Account Number and IFSC Code are Required'
            ], 403);
        }
        
        $bank_account_no = $request->bank_account_no;
        $bank_ifsc_code = $request->bank_ifsc_code;
        $nf_verification = $request->input('nf_verification', true);
        
        // Generate cache key for this bank verification
        $cacheKey = $this->generateBankVerificationCacheKey($bank_account_no, $bank_ifsc_code);
        
        // Check if we have cached result for these bank details
        $cachedResult = Cache::get($cacheKey);
        if ($cachedResult) {
            return response()->json([
                'status' => 'success',
                'data' => $cachedResult,
                'cached' => true,
                'message' => 'Result retrieved from cache'
            ]);
        }
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'bank_account_no' => $bank_account_no,
                'bank_ifsc_code' => $bank_ifsc_code,
                'nf_verification' => $nf_verification
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/validate_bank_account', $body);

            // Check if the request was successful
            if ($response->successful()) {
                $responseData = $response->json();
                
                // Store the response in cache for 30 minutes (1800 seconds)
                Cache::put($cacheKey, $responseData, 1800);
                
                return response()->json([
                    'status' => 'success',
                    'data' => $responseData,
                    'cached' => false,
                    'message' => 'Result fetched from API and cached'
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clear bank verification cache (Admin utility)
     */
    public function clearBankVerificationCache(Request $request)
    {
        $bankAccountNo = $request->input('bank_account_no');
        $ifscCode = $request->input('bank_ifsc_code');
        
        if ($bankAccountNo && $ifscCode) {
            $cacheKey = $this->generateBankVerificationCacheKey($bankAccountNo, $ifscCode);
            Cache::forget($cacheKey);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Cache cleared for specified bank details'
            ]);
        }
        
        return response()->json([
            'status' => 'error',
            'message' => 'Bank account number and IFSC code are required'
        ], 400);
    }

    /**
     * Create RC (Vehicle Registration Certificate) verification task
     */
    private function createRCTask(Request $request)
    {
        // Validate the input RC number
        $request->validate([
            'rc_number' => 'required|string|min:8|max:20',
        ], [
            'rc_number.required' => 'RC number is required.',
            'rc_number.string' => 'RC number must be a string.',
            'rc_number.min' => 'RC number must be at least 8 characters.',
            'rc_number.max' => 'RC number must not exceed 20 characters.',
        ]);
       
        if(!isset($request->rc_number)) {
            return response()->json([
                'status' => 'error',
                'message' => 'RC Number is Required'
            ], 403);
        }
        
        $rc_number = strtoupper($request->rc_number); // RC numbers are typically uppercase
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),
            'api-key' => env('IDFY_API_KEY')
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'rc_number' => $rc_number
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->withOptions(['verify' => false]) // Disable SSL verification for development
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/ind_rc_basic', $body);

            // Check if the request was successful
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json()
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(),
                'error_code' => $response->status(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }
}
