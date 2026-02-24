<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GSTVerificationApiController extends Controller
{
    public function gstCreateTask(Request $request)
    {
        // Validate the input GST number
        $request->validate([
            'gst_number' => 'required|string|size:15', // Assuming GST number has a size of 15 characters
        ], [
            'gst_number.required' => 'GST number is required.',
            'gst_number.string' => 'GST number must be a string.',
            'gst_number.size' => 'GST number must be exactly 15 characters.',
        ]);
       
        if(!isset($request->gst_number))
        {
            return response()->json([
                'status' => 'error',
                'message' => 'GST Number is Required'
            ], 403);
        }
        $gst_number = $request->gst_number;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),  // Use environment variables to keep sensitive data
            'api-key' => env('IDFY_API_KEY')         // Same for API key
        ];

        $taskId = Str::uuid()->toString();
        $groupId = Str::uuid()->toString();
        // Prepare the request body
        $body = [
            'task_id' => $taskId,
            'group_id' => $groupId,
            'data' => [
                'gstin' => $gst_number,
                'filing_details' => true,  // Could be true or false
                'e_invoice_details' => true  // Could be true or false
            ]
        ];

        try {
            // Make a POST request using the Laravel HTTP client
            $response = Http::withHeaders($headers)
                ->post('https://eve.idfy.com/v3/tasks/async/verify_with_source/ind_gst_certificate', $body);

            // Check if the request was successful
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json() // Return the JSON response from the API
                ]);
            }

            // If not successful, return the error details
            return response()->json([
                'status' => 'error',
                'message' => $response->body(), // Return the error response
                'error_code' => $response->status(), // Include the HTTP error code for better debugging
            ], $response->status());

        } catch (\Exception $e) {
            // If an exception occurs (e.g., network issues), catch it and return a meaningful error message
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()  // Return the exception message for debugging
            ], 500);
        }
    }
    

    public function gstGetTask(Request $request)
    {
        if(!isset($request->request_id))
        {
            return response()->json([
                'status' => 'error',
                'message' => 'Please Provide Request ID'
            ], 403);
        }
        $requestID = $request->request_id;
       
        // Setup the headers
        $headers = [
            'Content-Type' => 'application/json',
            'account-id' => env('IDFY_ACCOUNT_ID'),  // Use environment variables to keep sensitive data
            'api-key' => env('IDFY_API_KEY')         // Same for API key
        ];

        try {
            $body = [
                'request_id' => $requestID,
            ];

            // Sending request to get data from the create task request
            $response2 = Http::withHeaders($headers)
                ->get("https://eve.idfy.com/v3/tasks", $body);

            if ($response2->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response2->json() // Return the JSON response from the API
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => $response2->body(), // Return the error response
                'error_code' => $response2->status(), // Include the HTTP error code for better debugging
            ], $response2->status());

        } catch (\Exception $e) {
            // If an exception occurs (e.g., network issues), catch it and return a meaningful error message
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while connecting to the external service.',
                'error_details' => $e->getMessage()  // Return the exception message for debugging
            ], 500);
        }
    }
}