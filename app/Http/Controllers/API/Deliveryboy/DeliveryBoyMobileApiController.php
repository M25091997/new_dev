<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\DeliveryBoy;
use App\Models\DeliveryBoyGigBooking;
use App\Models\DeliveryBoyGig;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Info(
 *     title="BringMart Delivery Boy API",
 *     version="1.0.0",
 *     description="Interactive API documentation for BringMart Delivery Boy Mobile Application"
 * )
 * 
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Local Development Server"
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class DeliveryBoyMobileApiController extends Controller
{
    /**
     * @OA\Post(
     *     path="/deliveryboy/status/toggle-online",
     *     tags={"Status Management"},
     *     summary="Toggle Online/Offline Status",
     *     description="Allow delivery boy to go online or offline. User can only go online if they have booked gigs and the time is within 15 minutes before the gig starts or during the gig time (between start and end time).",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="boolean", description="true for online, false for offline", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Status updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Successfully marked as online!"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error or cannot go online",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot go online yet. You can go online at 05:45 AM (15 minutes before your 06:00 AM gig)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing token",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function toggleOnlineStatus(Request $request)
    {
        // Auto-reset expired bookings first
        $this->resetExpiredBookings();
        
        $validator = Validator::make($request->all(), [
            'status' => 'required|boolean' // true for online, false for offline
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            $isOnline = $request->status;

            // If trying to go online, check validations
            if ($isOnline) {
                // Check cash limit first
                if ($deliveryBoy->exceedsCashLimit()) {
                    $cashInfo = $deliveryBoy->getCashLimitInfo();
                    return response()->json([
                        'status' => 0,
                        'message' => $cashInfo['message'],
                        'data' => [
                            'cash_info' => $cashInfo,
                            'requires_payment' => true
                        ]
                    ]);
                }

                $today = Carbon::today();
                $todayBookings = DeliveryBoyGigBooking::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('booking_date', $today->format('Y-m-d'))
                    ->where('status', '!=', 'cancelled')
                    ->get();
                
                $validationResult = $this->validateOnlineStatus($deliveryBoy->id, $todayBookings);
                if (!$validationResult['can_go_online']) {
                    return CommonHelper::responseError($validationResult['reason']);
                }
            }

            // Update online status
            $deliveryBoy->is_available = $isOnline ? 1 : 0;
            $deliveryBoy->save();

            $statusText = $isOnline ? 'online' : 'offline';
            return CommonHelper::responseSuccess("Successfully marked as {$statusText}!");

        } catch (\Exception $e) {
            \Log::error('Toggle online status error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Auto-reset expired bookings (call this method periodically)
     */
    private function resetExpiredBookings()
    {
        $today = Carbon::today();
        $currentTime = Carbon::now();
        
        // Get all active bookings
        $activeBookings = DeliveryBoyGigBooking::with('gig')
            ->where('status', 'booked')
            ->get();
        
        \Log::info('Auto-reset: Checking bookings', [
            'total_bookings' => $activeBookings->count(),
            'today' => $today->format('Y-m-d'),
            'current_time' => $currentTime->format('H:i:s')
        ]);
        
        $expiredCount = 0;
        
        foreach ($activeBookings as $booking) {
            $shouldExpire = false;
            
            // Check if booking date is in the past (daily reset)
            $bookingDate = Carbon::parse($booking->booking_date);
            if ($bookingDate->lt($today)) {
                $shouldExpire = true;
                \Log::info('Daily reset: Expiring old booking', [
                    'booking_id' => $booking->id,
                    'booking_date' => $booking->booking_date,
                    'today' => $today->format('Y-m-d')
                ]);
            }
            
            // Check if gig time slot has expired (time-based reset)
            if ($booking->gig) {
                $gigEndTime = Carbon::parse($booking->gig->end_time);
                if ($gigEndTime->lt($currentTime)) {
                    $shouldExpire = true;
                    \Log::info('Time slot reset: Expiring expired gig booking', [
                        'booking_id' => $booking->id,
                        'gig_end_time' => $booking->gig->end_time,
                        'current_time' => $currentTime->format('H:i:s')
                    ]);
                }
            }
            
            if ($shouldExpire) {
                // Cancel the booking
                $booking->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now()
                ]);
                
                // Decrease gig booking count
                if ($booking->gig) {
                    $booking->gig->decrement('current_bookings');
                }
                
                // Check if delivery boy has any other active bookings
                if ($booking->delivery_boy_id) {
                    $hasActiveBookings = DeliveryBoyGigBooking::where('delivery_boy_id', $booking->delivery_boy_id)
                        ->where('status', 'booked')
                        ->where('id', '!=', $booking->id)
                        ->exists();
                    
                    // If no active bookings, set delivery boy offline
                    if (!$hasActiveBookings) {
                        $deliveryBoy = DeliveryBoy::find($booking->delivery_boy_id);
                        if ($deliveryBoy && $deliveryBoy->is_available == 1) {
                            $deliveryBoy->is_available = 0;
                            $deliveryBoy->save();
                            
                            \Log::info('Auto-offline: Delivery boy set offline due to expired gig', [
                                'delivery_boy_id' => $booking->delivery_boy_id,
                                'booking_id' => $booking->id,
                                'gig_id' => $booking->gig_id
                            ]);
                        }
                    }
                }
                
                $expiredCount++;
            }
        }
        
        // Check all online delivery boys who don't have active bookings
        $onlineDeliveryBoys = DeliveryBoy::where('is_available', 1)
            ->where('status', 1)
            ->get();
        
        $offlineCount = 0;
        foreach ($onlineDeliveryBoys as $deliveryBoy) {
            // Check if delivery boy has any active bookings
            $hasActiveBookings = DeliveryBoyGigBooking::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', 'booked')
                ->exists();
            
            // If no active bookings, set offline
            if (!$hasActiveBookings) {
                $deliveryBoy->is_available = 0;
                $deliveryBoy->save();
                $offlineCount++;
                
                \Log::info('Auto-offline: Delivery boy set offline - no active bookings', [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'name' => $deliveryBoy->name
                ]);
            }
        }
        
        if ($expiredCount > 0 || $offlineCount > 0) {
            \Log::info('Auto-reset completed', [
                'expired_bookings_count' => $expiredCount,
                'offline_delivery_boys_count' => $offlineCount,
                'reset_time' => Carbon::now()->format('Y-m-d H:i:s')
            ]);
        }
        
        return $expiredCount;
    }

    /**
     * Validate if delivery boy can go online
     * 
     * @param int $deliveryBoyId
     * @param \Illuminate\Support\Collection $todayBookings
     * @return array
     */
    private function validateOnlineStatus($deliveryBoyId, $todayBookings)
    {
        // If no gigs booked for today, cannot go online
        if ($todayBookings->isEmpty()) {
            return [
                'can_go_online' => false,
                'reason' => 'You cannot go online without booking any gigs for today. Please book a gig first.',
                'valid_bookings' => 0
            ];
        }

        // Check if any booked gig's time slot is valid for going online
        $currentTime = Carbon::now();
        $hasValidBooking = false;
        $validBookingsCount = 0;
        $nearestGigMessage = '';
        $earliestStartTime = null;

        foreach ($todayBookings as $booking) {
            $gig = DeliveryBoyGig::find($booking->gig_id);
            
            if ($gig) {
                // Parse booking date and gig times
                $bookingDateStr = $booking->booking_date->format('Y-m-d');
                $gigStartTimeStr = $gig->start_time->format('H:i:s');
                $gigEndTimeStr = $gig->end_time->format('H:i:s');
                
                $gigStartTime = Carbon::parse($bookingDateStr . ' ' . $gigStartTimeStr);
                $gigEndTime = Carbon::parse($bookingDateStr . ' ' . $gigEndTimeStr);
                
                // Calculate 15 minutes before start time
                $allowedStartTime = $gigStartTime->copy()->subMinutes(15);
                
                // Check if current time is within allowed window (15 min before start OR during gig time)
                // User can go online if: currentTime >= (startTime - 15min) AND currentTime <= endTime
                if ($currentTime >= $allowedStartTime && $currentTime <= $gigEndTime) {
                    $hasValidBooking = true;
                    $validBookingsCount++;
                }
                
                // Track the nearest upcoming gig for helpful message
                if ($currentTime < $allowedStartTime) {
                    if (!$earliestStartTime || $allowedStartTime < $earliestStartTime) {
                        $earliestStartTime = $allowedStartTime;
                        $nearestGigMessage = "You can go online at " . $allowedStartTime->format('h:i A') . " (15 minutes before your " . $gigStartTime->format('h:i A') . " gig)";
                    }
                }
            }
        }

        if (!$hasValidBooking) {
            // If there's an upcoming gig, show helpful message
            if ($nearestGigMessage) {
                return [
                    'can_go_online' => false,
                    'reason' => 'Cannot go online yet. ' . $nearestGigMessage,
                    'valid_bookings' => 0
                ];
            }
            
            // All gigs have ended
            return [
                'can_go_online' => false,
                'reason' => 'Cannot go online. All your booked gigs for today have ended. Please book a new gig for tomorrow.',
                'valid_bookings' => 0
            ];
        }

        return [
            'can_go_online' => true,
            'reason' => '',
            'valid_bookings' => $validBookingsCount
        ];
    }

    /**
     * @OA\Get(
     *     path="/deliveryboy/status/online-status",
     *     tags={"Status Management"},
     *     summary="Get Current Online Status",
     *     description="Get delivery boy's current online status and today's gig information",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Status information retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Status retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="is_online", type="boolean", example=true),
     *                 @OA\Property(property="has_gigs_booked_today", type="boolean", example=true),
     *                 @OA\Property(property="has_valid_booking", type="boolean", example=true),
     *                 @OA\Property(property="can_go_online", type="boolean", example=true),
     *                 @OA\Property(property="today_bookings", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="current_time", type="string", format="date-time", example="2024-01-15T14:30:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing token"
     *     )
     * )
     */
    public function getOnlineStatus(Request $request)
    {
        try {
            // Auto-reset expired bookings first
            $this->resetExpiredBookings();
            
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;
            
            $today = Carbon::today();
            
            // Get today's bookings
            $todayBookings = DeliveryBoyGigBooking::with(['gig' => function($query) {
                $query->select('id', 'start_time', 'end_time', 'gig_type');
            }])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->where('booking_date', $today->format('Y-m-d'))
            ->where('status', '!=', 'cancelled')
            ->get();

            // Check if delivery boy can go online
            $canGoOnline = $this->validateOnlineStatus($deliveryBoy->id, $todayBookings);
            
            return CommonHelper::responseSuccess([
                'can_go_online' => $canGoOnline['can_go_online'],
                'reason' => $canGoOnline['reason'],
                'current_status' => $deliveryBoy->is_available ? 'online' : 'offline',
                'today_bookings' => $todayBookings->count(),
                'valid_bookings' => $canGoOnline['valid_bookings']
            ], "Online status retrieved successfully");
            
        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }


    /**
     * @OA\Get(
     *     path="/deliveryboy/status/today-schedule",
     *     tags={"Status Management"},
     *     summary="Get Today's Schedule",
     *     description="Get delivery boy's complete schedule for today with gig details and status",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Schedule retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Schedule retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="schedule", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="total_bookings", type="integer", example=3),
     *                 @OA\Property(property="active_bookings", type="integer", example=1),
     *                 @OA\Property(property="upcoming_bookings", type="integer", example=1),
     *                 @OA\Property(property="expired_bookings", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing token"
     *     )
     * )
     */
    public function getTodaySchedule(Request $request)
    {
        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            $today = Carbon::today();
            
            $schedule = DeliveryBoyGigBooking::with(['gig' => function($query) {
                $query->select('id', 'start_time', 'end_time', 'gig_type', 'description', 'city_id');
            }])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->whereDate('booked_at', $today)
            ->where('status', '!=', 'cancelled')
            ->orderBy('booked_at', 'asc')
            ->get();

            // Add status for each booking (active, expired, upcoming)
            $currentTime = Carbon::now();
            foreach ($schedule as $booking) {
                if ($booking->gig) {
                    $startTime = Carbon::parse($booking->gig->start_time);
                    $endTime = Carbon::parse($booking->gig->end_time);
                    
                    if ($currentTime->lt($startTime)) {
                        $booking->gig_status = 'upcoming';
                    } elseif ($currentTime->between($startTime, $endTime)) {
                        $booking->gig_status = 'active';
                    } else {
                        $booking->gig_status = 'expired';
                    }
                }
            }

            $data = [
                'schedule' => $schedule,
                'total_bookings' => $schedule->count(),
                'active_bookings' => $schedule->where('gig_status', 'active')->count(),
                'upcoming_bookings' => $schedule->where('gig_status', 'upcoming')->count(),
                'expired_bookings' => $schedule->where('gig_status', 'expired')->count()
            ];

            return CommonHelper::responseWithData($data);

        } catch (\Exception $e) {
            \Log::error('Get today schedule error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * @OA\Post(
     *     path="/deliveryboy/account/delete",
     *     tags={"Account Management"},
     *     summary="Soft Delete Delivery Boy Account",
     *     description="Soft delete (deactivate) the delivery boy account by setting status to 'Removed'. This action marks the account as deleted but retains data in the system.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="reason", type="string", description="Optional reason for account deletion", example="No longer interested in delivery work")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Account deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Your account has been deleted successfully!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error deleting account",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="You have pending deliveries. Please complete them before deleting your account.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing token"
     *     )
     * )
     */
    public function deleteAccount(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            // Check if demo mode
            if ($deliveryBoy->mobile == '1234567890' && function_exists('isDemoMode') && isDemoMode()) {
                return CommonHelper::responseError("This function is not available in demo mode!");
            }

            // Check for pending orders
            $pendingOrderCount = $deliveryBoy->pending_order_count;
            if ($pendingOrderCount > 0) {
                return CommonHelper::responseError("You have {$pendingOrderCount} pending deliveries. Please complete them before deleting your account.");
            }

            // Check for active gig bookings
            $activeBookings = DeliveryBoyGigBooking::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', 'booked')
                ->where('booking_date', '>=', Carbon::today()->format('Y-m-d'))
                ->count();

            if ($activeBookings > 0) {
                return CommonHelper::responseError("You have {$activeBookings} active gig bookings. Please cancel them before deleting your account.");
            }

            // Soft delete by setting status to Removed (7)
            $deliveryBoy->status = DeliveryBoy::$statusRemoved;
            $deliveryBoy->is_available = 0; // Set offline
            $deliveryBoy->remark = $request->reason ?? 'Account deleted by user';
            $deliveryBoy->save();

            // Remove FCM tokens to stop notifications
            DB::table('user_tokens')
                ->where('user_id', $deliveryBoy->id)
                ->where('type', 'delivery_boy')
                ->delete();

            // Optionally deactivate admin user as well
            if ($deliveryBoy->admin) {
                $deliveryBoy->admin->status = 0; // Deactivate admin account
                $deliveryBoy->admin->save();
            }

            return CommonHelper::responseSuccess("Your account has been deleted successfully!");

        } catch (\Exception $e) {
            \Log::error('Delete delivery boy account error: ' . $e->getMessage());
            return CommonHelper::responseError("Error deleting account: " . $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/deliveryboy/profile/update",
     *     tags={"Profile Management"},
     *     summary="Update Delivery Boy Profile",
     *     description="Update delivery boy profile - currently allows updating vehicle number and alternate phone number only",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="vehicle_number", type="string", description="Vehicle registration number", example="MH12AB1234"),
     *             @OA\Property(property="alternate_phone", type="string", description="Alternate phone number", example="9876543210")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Profile updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Profile updated successfully!"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="mobile", type="string", example="1234567890"),
     *                 @OA\Property(property="alternate_phone", type="string", example="9876543210"),
     *                 @OA\Property(property="vehicle_number", type="string", example="MH12AB1234"),
     *                 @OA\Property(property="vehicle_type", type="string", example="bike")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Validation error message")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing token"
     *     )
     * )
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            // Validate the request
            $validator = Validator::make($request->all(), [
                'vehicle_number' => 'nullable|string|max:50',
                'alternate_phone' => 'nullable|string|max:20|regex:/^[0-9]+$/',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            // Update only the allowed fields
            $updated = false;

            if ($request->has('vehicle_number')) {
                $deliveryBoy->vehicle_number = $request->vehicle_number;
                $updated = true;
            }

            if ($request->has('alternate_phone')) {
                $deliveryBoy->alternate_phone = $request->alternate_phone;
                $updated = true;
            }

            if (!$updated) {
                return CommonHelper::responseError("No fields to update. Please provide vehicle_number or alternate_phone.");
            }

            $deliveryBoy->save();

            // Return updated profile data
            $profileData = [
                'id' => $deliveryBoy->id,
                'name' => $deliveryBoy->name,
                'mobile' => $deliveryBoy->mobile,
                'alternate_phone' => $deliveryBoy->alternate_phone,
                'vehicle_number' => $deliveryBoy->vehicle_number,
                'vehicle_type' => $deliveryBoy->vehicle_type,
                'address' => $deliveryBoy->address,
            ];

            return CommonHelper::responseSuccess("Profile updated successfully!", $profileData);

        } catch (\Exception $e) {
            \Log::error('Update delivery boy profile error: ' . $e->getMessage());
            return CommonHelper::responseError("Error updating profile: " . $e->getMessage());
        }
    }

    public function getAppUpdate()
    {
        return CommonHelper::responseSuccessWithData("Settings retrieved successfully", [
            'delivery_boy_app_version' => \App\Models\Setting::get_value('delivery_boy_app_version') ?: '1.0.0',
            'delivery_boy_app_download_url' => \App\Models\Setting::get_value('delivery_boy_app_download_url') ?: ''
        ]);
    }

    /**
     * @OA\Post(
     *     path="/deliveryboy/notifications",
     *     tags={"Notifications"},
     *     summary="Get Delivery Boy Notifications",
     *     description="Fetch paginated list of notifications for the authenticated delivery boy",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="limit", type="integer", example=10),
     *             @OA\Property(property="offset", type="integer", example=0)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notifications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Notifications retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="total", type="integer", example=25),
     *                 @OA\Property(property="notifications", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     )
     * )
     */
    public function getNotifications(Request $request)
    {
        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            $limit = $request->input('limit', 10);
            $offset = $request->input('offset', 0);

            $query = \App\Models\DeliveryBoyNotification::where('delivery_boy_id', $deliveryBoy->id);
            $total = $query->count();
            
            $notifications = $query->orderBy('created_at', 'desc')
                ->skip($offset)
                ->take($limit)
                ->get();

            return CommonHelper::responseSuccessWithData("Notifications retrieved successfully", [
                'total' => $total,
                'notifications' => $notifications
            ]);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error fetching notifications: " . $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/deliveryboy/notifications/mark-as-read",
     *     tags={"Notifications"},
     *     summary="Mark Notification as Read",
     *     description="Mark a specific notification or all notifications as read for the authenticated delivery boy",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="string", description="Notification ID or 'all' to mark all as read", example="5")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification marked as read successfully"
     *     )
     * )
     */
    public function markNotificationRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required' // Can be numeric ID or "all"
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            $query = \App\Models\DeliveryBoyNotification::where('delivery_boy_id', $deliveryBoy->id);

            if ($request->id === 'all') {
                $query->where('is_read', 0)->update([
                    'is_read' => 1,
                    'read_at' => now()
                ]);
                $message = "All notifications marked as read";
            } else {
                $notification = $query->where('id', $request->id)->first();
                if (!$notification) {
                    return CommonHelper::responseError("Notification not found!");
                }
                $notification->update([
                    'is_read' => 1,
                    'read_at' => now()
                ]);
                $message = "Notification marked as read";
            }

            return CommonHelper::responseSuccess($message);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error updating notification: " . $e->getMessage());
        }
    }
}
