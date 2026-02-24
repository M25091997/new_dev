<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\DeliveryBoyGig;
use App\Models\DeliveryBoyGigBooking;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DeliveryBoyGigsApiController extends Controller
{
    /**
     * Get all gigs with filters (Admin Panel)
     */
    public function getGigs(Request $request)
    {
        try {
            $query = DeliveryBoyGig::with(['city']);

            // Apply filters
            if ($request->has('city_id') && $request->city_id) {
                $query->where('city_id', $request->city_id);
            }



            if ($request->has('gig_type') && $request->gig_type) {
                $query->where('gig_type', $request->gig_type);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            if ($request->has('is_featured') && $request->is_featured !== null && $request->is_featured !== '') {
                $query->where('is_featured', $request->is_featured);
            }

            $gigs = $query->orderBy('start_time', 'asc')
                         ->paginate($request->get('per_page', 15));

            return CommonHelper::responseWithData($gigs);
        } catch (\Exception $e) {
            return CommonHelper::responseError("Error fetching gigs: " . $e->getMessage());
        }
    }

    /**
     * Get available gigs for delivery boys (Mobile App)
     */
    public function getAvailableGigs(Request $request)
    {
        try {
            $query = DeliveryBoyGig::with(['city'])
                ->active()
                ->available();

            if ($request->has('city_id') && $request->city_id) {
                $query->where('city_id', $request->city_id);
            }


            if ($request->has('gig_type') && $request->gig_type) {
                $query->where('gig_type', $request->gig_type);
            }

            $gigs = $query->orderBy('gig_type', 'asc')
                         ->orderBy('start_time', 'asc')
                         ->get();

            // Group gigs by type for better mobile display
            $groupedGigs = $gigs->groupBy('gig_type');

            return CommonHelper::responseWithData([
                'gigs' => $gigs,
                'grouped_gigs' => $groupedGigs,
                'gig_types' => DeliveryBoyGig::getGigTypes()
            ]);
        } catch (\Exception $e) {
            return CommonHelper::responseError("Error fetching available gigs: " . $e->getMessage());
        }
    }

    /**
     * Create a new gig
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'city_id' => 'nullable|exists:cities,id',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'gig_type' => 'required|in:breakfast,lunch,dinner,late_night',
                'min_rate' => 'required|numeric|min:0',
                'max_rate' => 'required|numeric|min:0|gte:min_rate',
                'bonus_rate' => 'nullable|numeric|min:0',
                'max_delivery_boys' => 'required|integer|min:1|max:100',
                'description' => 'nullable|string|max:500',
                'requirements' => 'nullable|string|max:500',
                'is_featured' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError("Validation failed", $validator->errors());
            }

            $gig = DeliveryBoyGig::create($request->all());

            return CommonHelper::responseWithData($gig->load(['city']), "Gig created successfully");
        } catch (\Exception $e) {
            return CommonHelper::responseError("Error creating gig: " . $e->getMessage());
        }
    }

    /**
     * Book a gig (Delivery Boy)
     */
    public function bookGig(Request $request, $id)
    {
        try {
            $gig = DeliveryBoyGig::findOrFail($id);

            if (!$gig->canBeBooked()) {
                return CommonHelper::responseError("Gig is not available for booking");
            }

            $deliveryBoyId = auth()->id(); // Assuming delivery boy is authenticated

            // Check if already booked
            $existingBooking = DeliveryBoyGigBooking::where('gig_id', $gig->id)
                ->where('delivery_boy_id', $deliveryBoyId)
                ->first();

            if ($existingBooking) {
                return CommonHelper::responseError("You have already booked this gig");
            }

            DB::beginTransaction();

            try {
                // Create booking
                $booking = DeliveryBoyGigBooking::create([
                    'gig_id' => $gig->id,
                    'delivery_boy_id' => $deliveryBoyId,
                    'status' => DeliveryBoyGigBooking::$statusBooked,
                    'booked_at' => Carbon::now()
                ]);

                // Increment gig bookings
                $gig->incrementBookings();

                DB::commit();

                return CommonHelper::responseWithData($booking->load(['gig', 'deliveryBoy']), "Gig booked successfully");
            } catch (\Exception $e) {
                DB::rollback();
                throw $e;
            }

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error booking gig: " . $e->getMessage());
        }
    }

    /**
     * Bulk create gigs
     */
    public function bulkCreateGigs(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'city_id' => 'nullable|exists:cities,id',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'gig_type' => 'required|in:breakfast,lunch,dinner,late_night',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'min_rate' => 'required|numeric|min:0',
                'max_rate' => 'required|numeric|min:0|gte:min_rate',
                'bonus_rate' => 'nullable|numeric|min:0',
                'max_delivery_boys' => 'required|integer|min:1|max:100',
                'description' => 'nullable|string|max:500',
                'requirements' => 'nullable|string|max:500',
                'is_featured' => 'nullable|boolean',
                'exclude_days' => 'nullable|array',
                'exclude_days.*' => 'integer|min:0|max:6' // 0=Sunday, 6=Saturday
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError("Validation failed", $validator->errors());
            }

            $excludeDays = $request->exclude_days ?? [];
            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);
            $createdGigs = [];

            DB::beginTransaction();

            try {
                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    // Skip excluded days
                    if (in_array($date->dayOfWeek, $excludeDays)) {
                        continue;
                    }

                    $gigData = [
                        'city_id' => $request->city_id,
                        'start_time' => $request->start_time,
                        'end_time' => $request->end_time,
                        'gig_type' => $request->gig_type,
                        'min_rate' => $request->min_rate,
                        'max_rate' => $request->max_rate,
                        'bonus_rate' => $request->bonus_rate,
                        'max_delivery_boys' => $request->max_delivery_boys,
                        'description' => $request->description,
                        'requirements' => $request->requirements,
                        'is_featured' => $request->is_featured ?? false
                    ];

                    $gig = DeliveryBoyGig::create($gigData);
                    $createdGigs[] = $gig;
                }

                DB::commit();

                return CommonHelper::responseWithData([
                    'created_gigs' => count($createdGigs),
                    'gigs' => $createdGigs
                ], "Bulk gigs created successfully");

            } catch (\Exception $e) {
                DB::rollback();
                throw $e;
            }

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error creating bulk gigs: " . $e->getMessage());
        }
    }

    /**
     * Update a gig
     */
    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'city_id' => 'nullable|exists:cities,id',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'gig_type' => 'required|in:breakfast,lunch,dinner,late_night',
                'min_rate' => 'required|numeric|min:0',
                'max_rate' => 'required|numeric|min:0|gte:min_rate',
                'bonus_rate' => 'nullable|numeric|min:0',
                'max_delivery_boys' => 'required|integer|min:1',
                'status' => 'required|in:active,inactive,completed,cancelled',
                'description' => 'nullable|string|max:500',
                'requirements' => 'nullable|string|max:500',
                'is_featured' => 'boolean'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError("Validation failed", $validator->errors());
            }

            $gig = DeliveryBoyGig::findOrFail($id);
            
            $gig->update($request->only([
                'city_id', 'start_time', 'end_time', 'gig_type',
                'min_rate', 'max_rate', 'bonus_rate', 'max_delivery_boys',
                'status', 'description', 'requirements', 'is_featured'
            ]));

            return CommonHelper::responseWithData($gig->fresh(), "Gig updated successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error updating gig: " . $e->getMessage());
        }
    }

    /**
     * Delete a gig
     */
    public function destroy($id)
    {
        try {
            $gig = DeliveryBoyGig::findOrFail($id);
            
            // Check if gig has active bookings
            $activeBookings = DeliveryBoyGigBooking::where('gig_id', $id)
                ->whereIn('status', ['booked', 'confirmed'])
                ->count();
                
            if ($activeBookings > 0) {
                return CommonHelper::responseError("Cannot delete gig with active bookings. Please cancel bookings first.");
            }
            
            $gig->delete();
            
            return CommonHelper::responseWithData(null, "Gig deleted successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error deleting gig: " . $e->getMessage());
        }
    }

    /**
     * Get gig bookings
     */
    public function getGigBookings($id)
    {
        try {
            $gig = DeliveryBoyGig::findOrFail($id);
            
            $bookings = DeliveryBoyGigBooking::with(['deliveryBoy'])
                ->where('gig_id', $id)
                ->orderBy('booking_date', 'desc')
                ->orderBy('booked_at', 'desc')
                ->get();
                
            return CommonHelper::responseWithData($bookings, "Gig bookings retrieved successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving gig bookings: " . $e->getMessage());
        }
    }

    /**
     * Get gig statistics
     */
    public function getGigStatistics()
    {
        try {
            $totalGigs = DeliveryBoyGig::count();
            $activeGigs = DeliveryBoyGig::where('status', 'active')->count();
            $completedGigs = DeliveryBoyGig::where('status', 'completed')->count();
            $cancelledGigs = DeliveryBoyGig::where('status', 'cancelled')->count();
            
            $totalBookings = DeliveryBoyGigBooking::count();
            $activeBookings = DeliveryBoyGigBooking::whereIn('status', ['booked', 'confirmed'])->count();
            $completedBookings = DeliveryBoyGigBooking::where('status', 'completed')->count();
            
            $totalEarnings = DeliveryBoyGigBooking::where('status', 'completed')
                ->sum('earned_amount');
            $totalBonus = DeliveryBoyGigBooking::where('status', 'completed')
                ->sum('bonus_amount');

            $statistics = [
                'total_gigs' => $totalGigs,
                'active_gigs' => $activeGigs,
                'completed_gigs' => $completedGigs,
                'cancelled_gigs' => $cancelledGigs,
                'total_bookings' => $totalBookings,
                'active_bookings' => $activeBookings,
                'completed_bookings' => $completedBookings,
                'total_earnings' => number_format($totalEarnings, 2),
                'total_bonus' => number_format($totalBonus, 2),
                'total_revenue' => number_format($totalEarnings + $totalBonus, 2)
            ];

            return CommonHelper::responseWithData($statistics, "Statistics retrieved successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving statistics: " . $e->getMessage());
        }
    }
}