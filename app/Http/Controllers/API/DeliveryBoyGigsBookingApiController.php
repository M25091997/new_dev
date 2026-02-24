<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DeliveryBoyGig;
use App\Models\DeliveryBoyGigBooking;
use App\Models\DeliveryBoy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DeliveryBoyGigsBookingApiController extends Controller
{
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
     * Get available gigs for delivery boy (same day only)
     */
    public function getAvailableGigs(Request $request)
    {
        try {
            // Auto-reset expired bookings first
            $this->resetExpiredBookings();
            
            // Get delivery boy from authenticated admin user
            $adminUser = auth()->user();
            
            if (!$adminUser) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Find delivery boy by admin user ID
            $deliveryBoy = DeliveryBoy::where('admin_id', $adminUser->id)
                ->where('status', 1)
                ->first();

            if (!$deliveryBoy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delivery boy not found or inactive'
                ], 404);
            }

            $currentTime = Carbon::now();

            // Get all available gigs (no date restriction), that are still bookable
            $gigs = DeliveryBoyGig::with(['city'])
                ->where('city_id', $deliveryBoy->city_id)
                ->where('status', 'active')
                ->where('is_active', true)
                ->whereRaw('current_bookings < max_delivery_boys') // Not fully booked
                ->orderBy('start_time')
                ->get();

            // Transform gigs data for mobile app
            $transformedGigs = $gigs->map(function($gig) {
                return [
                    'id' => $gig->id,
                    'city_name' => $gig->city->name ?? 'Unknown',
                    'start_time' => $gig->start_time,
                    'end_time' => $gig->end_time,
                    'gig_type' => $gig->gig_type,
                    'gig_type_label' => ucfirst(str_replace('_', ' ', $gig->gig_type)),
                    'gig_type_icon' => $this->getGigTypeIcon($gig->gig_type),
                    'min_rate' => number_format($gig->min_rate, 2),
                    'max_rate' => number_format($gig->max_rate, 2),
                    'bonus_rate' => number_format($gig->bonus_rate, 2),
                    'total_rate' => number_format($gig->max_rate + $gig->bonus_rate, 2),
                    'rate_range' => '₹' . number_format($gig->min_rate, 2) . ' - ₹' . number_format($gig->max_rate, 2) . ' per hour',
                    'capacity' => $gig->max_delivery_boys,
                    'available_slots' => $gig->max_delivery_boys - $gig->current_bookings,
                    'booking_percentage' => round(($gig->current_bookings / $gig->max_delivery_boys) * 100, 1),
                    'is_featured' => $gig->is_featured,
                    'description' => $gig->description,
                    'requirements' => $gig->requirements,
                    'can_book' => true, // Always true since no date restriction
                    'booking_rule' => 'Book for any date'
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Available gigs retrieved successfully',
                'data' => [
                    'gigs' => $transformedGigs,
                    'total_gigs' => $transformedGigs->count(),
                    'delivery_boy' => [
                        'id' => $deliveryBoy->id,
                        'name' => $deliveryBoy->name,
                        'city' => $deliveryBoy->city->name ?? 'Unknown',
                        'status' => $deliveryBoy->status == 1 ? 'active' : 'inactive'
                    ],
                    'current_time' => $currentTime->format('H:i:s'),
                    'today_date' => Carbon::today()->format('d/m/Y'),
                    'booking_rule' => 'Book gigs for any date - booking date will be stored when you book'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error retrieving gigs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Book a gig for delivery boy
     */
    public function bookGig(Request $request)
    {
        try {
            // Auto-reset expired bookings first
            $this->resetExpiredBookings();
            
            $validator = Validator::make($request->all(), [
                'gig_id' => 'required',
                'gig_id.*' => 'integer'
            ]);

            if ($validator->fails()) {
                \Log::error('bookGig validation failed', [
                    'errors' => $validator->errors()->toArray(),
                    'request_data' => $request->all()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Get delivery boy from authenticated admin user
            $adminUser = auth()->user();
            
            // Handle both single gig ID and array of gig IDs
            $gigIds = is_array($request->gig_id) ? $request->gig_id : [$request->gig_id];

            // Find delivery boy by admin user ID
            $deliveryBoy = DeliveryBoy::where('admin_id', $adminUser->id)
                ->where('status', 1)
                ->first();

            if (!$deliveryBoy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delivery boy not found or inactive'
                ], 404);
            }

            // Check if delivery boy cash in hand exceeds limit
            if ($deliveryBoy->exceedsCashLimit()) {
                $cashInfo = $deliveryBoy->getCashLimitInfo();
                return response()->json([
                    'status' => false,
                    'message' => $cashInfo['message'],
                    'data' => [
                        'cash_info' => $cashInfo,
                        'requires_payment' => true,
                        'payment_endpoints' => [
                            'create_order' => '/api/deliveryboy/payment/create-order',
                            'verify_payment' => '/api/deliveryboy/payment/verify'
                        ]
                    ]
                ], 400);
            }

            $deliveryBoyId = $deliveryBoy->id;

            // Always use today's date for booking
            $bookingDate = Carbon::today()->format('Y-m-d');
            
            
            // No need to validate booking date as we always use today's date

            $successfulBookings = [];
            $failedBookings = [];

            // Process each gig ID
            foreach ($gigIds as $gigId) {
                try {
                    // Get the gig
                    $gig = DeliveryBoyGig::where('id', $gigId)
                        ->where('city_id', $deliveryBoy->city_id)
                        ->where('status', 'active')
                        ->where('is_active', true)
                        ->first();


                    if (!$gig) {
                        $failedBookings[] = [
                            'gig_id' => $gigId,
                            'reason' => 'Gig not found or not available'
                        ];
                        continue;
                    }

                    // Check if gig is not fully booked
                    if ($gig->current_bookings >= $gig->max_delivery_boys) {
                        $failedBookings[] = [
                            'gig_id' => $gigId,
                            'reason' => 'This gig is fully booked'
                        ];
                        continue;
                    }

                    // Check if delivery boy already booked this gig (only for same date)
                    $existingBooking = DeliveryBoyGigBooking::where('gig_id', $gigId)
                        ->where('delivery_boy_id', $deliveryBoyId)
                        ->where('booking_date', $bookingDate)
                        ->where('status', 'booked')
                        ->first();


                    if ($existingBooking) {
                        $failedBookings[] = [
                            'gig_id' => $gigId,
                            'reason' => 'You have already booked this gig for today'
                        ];
                        continue;
                    }

                    // // Check if delivery boy has any other gig booked for overlapping time on the same date
                    // $overlappingBooking = DeliveryBoyGigBooking::where('booking_date', $bookingDate)
                    //     ->where('delivery_boy_id', $deliveryBoyId)
                    //     ->where('status', 'booked')
                    //     ->whereHas('gig', function($query) use ($gig) {
                    //         $query->where(function($q) use ($gig) {
                    //             $q->whereBetween('start_time', [$gig->start_time, $gig->end_time])
                    //               ->orWhereBetween('end_time', [$gig->start_time, $gig->end_time])
                    //               ->orWhere(function($qq) use ($gig) {
                    //                   $qq->where('start_time', '<=', $gig->start_time)
                    //                      ->where('end_time', '>=', $gig->end_time);
                    //               });
                    //         });
                    //     })
                    //     ->first();

                    // if ($overlappingBooking) {
                    //     $failedBookings[] = [
                    //         'gig_id' => $gigId,
                    //         'reason' => 'You already have a gig booked for overlapping time slot'
                    //     ];
                    //     continue;
                    // }

                    // Create booking
                    $booking = DeliveryBoyGigBooking::create([
                        'gig_id' => $gigId,
                        'delivery_boy_id' => $deliveryBoyId,
                        'booking_date' => $bookingDate,
                        'status' => 'booked',
                        'booked_at' => Carbon::now()
                    ]);

                    \Log::info('Booking created successfully', [
                        'booking_id' => $booking->id,
                        'gig_id' => $gigId,
                        'delivery_boy_id' => $deliveryBoyId,
                        'booking_date' => $bookingDate
                    ]);

                    // Update gig booking count
                    $gig->increment('current_bookings');

                    $successfulBookings[] = [
                        'booking_id' => $booking->id,
                        'gig_id' => $gig->id,
                        'booking_date' => $bookingDate,
                        'start_time' => $gig->start_time,
                        'end_time' => $gig->end_time,
                        'gig_type' => ucfirst(str_replace('_', ' ', $gig->gig_type)),
                        'rate_range' => '₹' . number_format($gig->min_rate, 2) . ' - ₹' . number_format($gig->max_rate, 2) . ' per hour',
                        'bonus_rate' => '₹' . number_format($gig->bonus_rate, 2),
                        'total_potential' => '₹' . number_format($gig->max_rate + $gig->bonus_rate, 2)
                    ];

                } catch (\Exception $e) {
                    \Log::error('Error booking gig', [
                        'gig_id' => $gigId,
                        'delivery_boy_id' => $deliveryBoyId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $failedBookings[] = [
                        'gig_id' => $gigId,
                        'reason' => 'Error booking gig: ' . $e->getMessage()
                    ];
                }
            }

            // Handle response based on whether it's single or multiple gigs
            if (count($gigIds) == 1) {
                // Single gig booking - return original format for backward compatibility
                if (count($successfulBookings) > 0) {
                    $booking = $successfulBookings[0];
                    return response()->json([
                        'status' => true,
                        'message' => 'Gig booked successfully!',
                        'data' => [
                            'booking_id' => $booking['booking_id'],
                            'gig' => [
                                'id' => $booking['gig_id'],
                                'booking_date' => $booking['booking_date'],
                                'start_time' => $booking['start_time'],
                                'end_time' => $booking['end_time'],
                                'gig_type' => $booking['gig_type'],
                                'rate_range' => $booking['rate_range'],
                                'bonus_rate' => $booking['bonus_rate'],
                                'total_potential' => $booking['total_potential']
                            ],
                            'booking_time' => Carbon::parse($booking['booking_date'])->format('d/m/Y H:i:s')
                        ]
                    ]);
                } else {
                    $error = $failedBookings[0]['reason'] ?? 'Unknown error';
                    return response()->json([
                        'status' => false,
                        'message' => $error
                    ], 400);
                }
            } else {
                // Multiple gigs booking - return bulk format
                $response = [
                    'status' => count($successfulBookings) > 0,
                    'message' => count($successfulBookings) . ' gig(s) booked successfully out of ' . count($gigIds) . ' requested',
                    'data' => [
                        'successful_bookings' => $successfulBookings,
                        'failed_bookings' => $failedBookings,
                        'summary' => [
                            'total_requested' => count($gigIds),
                            'successful' => count($successfulBookings),
                            'failed' => count($failedBookings)
                        ]
                    ]
                ];
                return response()->json($response, 200);
            }

        } catch (\Exception $e) {
            \Log::error('bookGig method error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Error booking gig: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get delivery boy's booked gigs for today
     */
    public function getMyBookings(Request $request)
    {
        try {
            // Auto-reset expired bookings first
            $this->resetExpiredBookings();
            
            // Get delivery boy from authenticated admin user
            $adminUser = auth()->user();
            
            if (!$adminUser) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Find delivery boy by admin user ID
            $deliveryBoy = DeliveryBoy::where('admin_id', $adminUser->id)
                ->where('status', 1)
                ->orderBy('id', 'desc')
                ->first();
            
            if (!$deliveryBoy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delivery boy not found or inactive'
                ], 404);
            }
            
            $deliveryBoyId = $deliveryBoy->id;

            $today = Carbon::today();
            

            $bookings = DeliveryBoyGigBooking::with(['gig.city'])
                ->where('delivery_boy_id', $deliveryBoyId)
                ->where('booking_date', $today)
                ->where('status', 'booked')
                ->orderBy('booking_date')
                ->get();
                

            $transformedBookings = $bookings->map(function($booking) {
                $gig = $booking->gig;
                return [
                    'booking_id' => $booking->id,
                    'gig_id' => $gig->id,
                    'start_time' => $gig->start_time,
                    'end_time' => $gig->end_time,
                    'gig_type' => ucfirst(str_replace('_', ' ', $gig->gig_type)),
                    'gig_type_icon' => $this->getGigTypeIcon($gig->gig_type),
                    'rate_range' => '₹' . number_format($gig->min_rate, 2) . ' - ₹' . number_format($gig->max_rate, 2) . ' per hour',
                    'bonus_rate' => '₹' . number_format($gig->bonus_rate, 2),
                    'total_potential' => '₹' . number_format($gig->max_rate + $gig->bonus_rate, 2),
                    'city_name' => $gig->city->name ?? 'Unknown',
                    'description' => $gig->description,
                    'requirements' => $gig->requirements,
                    'booking_time' => is_null($booking->booking_date) ? null : $booking->booking_date->format('H:i:s'),
                    'status' => $booking->status,
                    'can_cancel' => $this->canCancelBooking($booking)
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Bookings retrieved successfully',
                'data' => [
                    'bookings' => $transformedBookings,
                    'total_bookings' => $transformedBookings->count(),
                    'today_date' => $today->format('d/m/Y'),
                    'delivery_boy_info' => [
                        'id' => $deliveryBoy->id,
                        'name' => $deliveryBoy->name,
                        'admin_id' => $adminUser->id
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error retrieving bookings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a gig booking
     */
    public function cancelBooking(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'booking_id' => 'required|integer'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Get delivery boy from authenticated admin user
            $adminUser = auth()->user();
            $bookingId = $request->booking_id;

            // Find delivery boy by admin user ID
            $deliveryBoy = DeliveryBoy::where('admin_id', $adminUser->id)
                ->where('status', 1)
                ->orderBy('id', 'desc')
                ->first();
            
            if (!$deliveryBoy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delivery boy not found or inactive'
                ], 404);
            }
            
            $deliveryBoyId = $deliveryBoy->id;

            // Debug: Check if booking exists at all
            $bookingCheck = DeliveryBoyGigBooking::where('id', $bookingId)->first();
            
            if (!$bookingCheck) {
                return response()->json([
                    'status' => false,
                    'message' => 'Booking ID does not exist'
                ], 404);
            }
            
            // Debug: Check ownership and status
            if ($bookingCheck->delivery_boy_id != $deliveryBoyId) {
                return response()->json([
                    'status' => false,
                    'message' => 'This booking does not belong to you',
                    'debug' => [
                        'booking_delivery_boy_id' => $bookingCheck->delivery_boy_id,
                        'your_delivery_boy_id' => $deliveryBoyId
                    ]
                ], 403);
            }
            
            if ($bookingCheck->status !== 'booked') {
                return response()->json([
                    'status' => false,
                    'message' => 'Booking is already ' . $bookingCheck->status,
                    'current_status' => $bookingCheck->status
                ], 400);
            }

            $booking = DeliveryBoyGigBooking::with('gig')
                ->where('id', $bookingId)
                ->where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 'booked')
                ->first();

            if (!$booking || !$booking->gig) {
                return response()->json([
                    'status' => false,
                    'message' => 'Booking or associated gig not found'
                ], 404);
            }

            // Check if cancellation is allowed (at least 1 hour before start time)
            // Use booking_date from the booking table
            $bookingDateStr = $booking->booking_date->format('Y-m-d');
            $startTimeStr = $booking->gig->start_time->format('H:i:s');
            $gigStartTime = Carbon::parse($bookingDateStr . ' ' . $startTimeStr);
            $cancellationDeadline = $gigStartTime->copy()->subHour();
            
            if (Carbon::now() > $cancellationDeadline) {
                return response()->json([
                    'status' => false,
                    'message' => 'Cannot cancel booking. Cancellation deadline has passed (1 hour before start time).'
                ], 400);
            }

            // Update booking status
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => Carbon::now()
            ]);

            // Decrease gig booking count
            $booking->gig->decrement('current_bookings');

            return response()->json([
                'status' => true,
                'message' => 'Booking cancelled successfully',
                'data' => [
                    'booking_id' => $booking->id,
                    'cancelled_at' => Carbon::now()->format('d/m/Y H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Cancel booking error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'booking_id' => $request->booking_id ?? null
            ]);
            
            return response()->json([
                'status' => false,
                'message' => 'Error cancelling booking: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to get gig type icon
     */
    private function getGigTypeIcon($gigType)
    {
        $icons = [
            'breakfast' => '🌅',
            'lunch' => '☀️',
            'dinner' => '🌙',
            'late_night' => '🌃'
        ];
        
        return $icons[$gigType] ?? '⏰';
    }

    /**
     * Helper method to check if gig can be booked
     * @param $gig - The gig object
     * @param $bookingDate - The date for which booking is being made (default: today)
     */
    private function canBookGig($gig, $bookingDate = null)
    {
        $bookingDate = $bookingDate ?? Carbon::today()->format('Y-m-d');
        $startTimeStr = $gig->start_time->format('H:i:s');
        $gigStartTime = Carbon::parse($bookingDate . ' ' . $startTimeStr);
        $bookingDeadline = $gigStartTime->copy()->subMinutes(30);
        
        return Carbon::now() <= $bookingDeadline && $gig->current_bookings < $gig->max_delivery_boys;
    }

    /**
     * Helper method to get booking deadline
     * @param $gig - The gig object
     * @param $bookingDate - The date for which booking is being made (default: today)
     */
    private function getBookingDeadline($gig, $bookingDate = null)
    {
        $bookingDate = $bookingDate ?? Carbon::today()->format('Y-m-d');
        $startTimeStr = $gig->start_time->format('H:i:s');
        $gigStartTime = Carbon::parse($bookingDate . ' ' . $startTimeStr);
        return $gigStartTime->copy()->subMinutes(30)->format('H:i:s');
    }

    /**
     * Helper method to get time until start
     * @param $gig - The gig object
     * @param $bookingDate - The date for which booking is being made (default: today)
     */
    private function getTimeUntilStart($gig, $bookingDate = null)
    {
        $bookingDate = $bookingDate ?? Carbon::today()->format('Y-m-d');
        $startTimeStr = $gig->start_time->format('H:i:s');
        $gigStartTime = Carbon::parse($bookingDate . ' ' . $startTimeStr);
        $now = Carbon::now();
        
        if ($now >= $gigStartTime) {
            return 'Started';
        }
        
        return $now->diffForHumans($gigStartTime, true);
    }

    /**
     * Helper method to check if booking can be cancelled
     * @param $booking - The booking object (needs both gig and booking_date)
     */
    private function canCancelBooking($booking)
    {
        $bookingDateStr = $booking->booking_date->format('Y-m-d');
        $startTimeStr = $booking->gig->start_time->format('H:i:s');
        $gigStartTime = Carbon::parse($bookingDateStr . ' ' . $startTimeStr);
        $cancellationDeadline = $gigStartTime->copy()->subHour();
        
        return Carbon::now() <= $cancellationDeadline;
    }

/**
     * Complete a booking (Admin function)
     */
    public function completeBooking($id)
    {
        try {
            $booking = DeliveryBoyGigBooking::findOrFail($id);
            
            if (!in_array($booking->status, ['booked', 'confirmed'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Only booked or confirmed gigs can be completed'
                ], 400);
            }
            
            // Calculate earned amount based on gig rates
            $gig = $booking->gig;
            $earnedAmount = $gig->max_rate + $gig->bonus_rate;
            
            $booking->update([
                'status' => 'completed',
                'completed_at' => Carbon::now(),
                'earned_amount' => $earnedAmount
            ]);
            
            return response()->json([
                'status' => true,
                'message' => 'Booking completed successfully',
                'data' => $booking->fresh()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error completing booking: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a booking (Admin function)
     */
    public function adminCancelBooking($id)
    {
        try {
            $booking = DeliveryBoyGigBooking::findOrFail($id);
            
            if ($booking->status !== 'booked') {
                return response()->json([
                    'status' => false,
                    'message' => 'Only booked gigs can be cancelled'
                ], 400);
            }
            
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => Carbon::now()
            ]);
            
            // Decrease gig booking count
            $gig = $booking->gig;
            $gig->decrement('current_bookings');
            
            return response()->json([
                'status' => true,
                'message' => 'Booking cancelled successfully',
                'data' => $booking->fresh()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error cancelling booking: ' . $e->getMessage()
            ], 500);
        }
    }
}
