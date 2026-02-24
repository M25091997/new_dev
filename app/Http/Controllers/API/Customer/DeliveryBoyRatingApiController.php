<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\DeliveryBoyRating;
use App\Models\DeliveryBoy;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class DeliveryBoyRatingApiController extends Controller
{
    /**
     * Save delivery boy rating by customer
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_boy_id' => 'required|integer|exists:delivery_boys,id',
            'rate' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
            'order_id' => 'nullable|integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Get authenticated customer
            $user = auth('api-customers')->user();
            if (!$user) {
                return CommonHelper::responseError("User not authenticated!");
            }

            $userId = $user->id;

            // Check if rating already exists
            $existingRating = DeliveryBoyRating::where('delivery_boy_id', $request->delivery_boy_id)
                ->where('user_id', $userId)
                ->first();

            if ($existingRating) {
                // Update existing rating
                $existingRating->rate = $request->rate;
                $existingRating->review = $request->review ?? null;
                $existingRating->order_id = $request->order_id ?? null;
                $existingRating->status = 1;
                $existingRating->save();

                // Update delivery boy's average rating
                $this->updateDeliveryBoyAverageRating($request->delivery_boy_id);

                $data = DeliveryBoyRating::with('deliveryBoy', 'order')->where('id', $existingRating->id)->first();
                return CommonHelper::responseSuccessWithData("Delivery boy rating updated successfully!", $data);
            } else {
                // Create new rating
                $deliveryBoyRating = new DeliveryBoyRating();
                $deliveryBoyRating->delivery_boy_id = $request->delivery_boy_id;
                $deliveryBoyRating->user_id = $userId;
                $deliveryBoyRating->rate = $request->rate;
                $deliveryBoyRating->review = $request->review ?? null;
                $deliveryBoyRating->order_id = $request->order_id ?? null;
                $deliveryBoyRating->status = 1;
                $deliveryBoyRating->save();

                // Update delivery boy's average rating
                $this->updateDeliveryBoyAverageRating($request->delivery_boy_id);

                $data = DeliveryBoyRating::with('deliveryBoy', 'order')->where('id', $deliveryBoyRating->id)->first();
                return CommonHelper::responseSuccessWithData("Delivery boy rating saved successfully!", $data);
            }
        } catch (\Exception $e) {
            Log::error('Delivery Boy Rating Save Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to save rating. Please try again.");
        }
    }

    /**
     * Get delivery boy rating list
     */
    public function getRatings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_boy_id' => 'required|integer|exists:delivery_boys,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 10);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $deliveryBoyId = $request->delivery_boy_id;

            $ratings = DeliveryBoyRating::with('user', 'order')
                ->where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->avg('rate');

            // Calculate rating distribution
            $oneStar = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->where('rate', 1)
                ->count();
            $twoStar = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->where('rate', 2)
                ->count();
            $threeStar = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->where('rate', 3)
                ->count();
            $fourStar = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->where('rate', 4)
                ->count();
            $fiveStar = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->where('rate', 5)
                ->count();

            $ratingsData = [
                'average_rating' => round($averageRating, 1),
                'total_ratings' => $total,
                'one_star_rating' => $oneStar,
                'two_star_rating' => $twoStar,
                'three_star_rating' => $threeStar,
                'four_star_rating' => $fourStar,
                'five_star_rating' => $fiveStar,
                'rating_list' => $ratings->orderBy($sort, $order)
                    ->skip($offset)
                    ->take($limit)
                    ->get()
            ];

            return CommonHelper::responseWithData($ratingsData, $total);
        } catch (\Exception $e) {
            Log::error('Get Delivery Boy Ratings Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Get single delivery boy rating by customer
     */
    public function getRating(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_boy_id' => 'required|integer|exists:delivery_boys,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $user = auth('api-customers')->user();
            if (!$user) {
                return CommonHelper::responseError("User not authenticated!");
            }

            $rating = DeliveryBoyRating::with('deliveryBoy', 'order')
                ->where('delivery_boy_id', $request->delivery_boy_id)
                ->where('user_id', $user->id)
                ->first();

            if (!$rating) {
                return CommonHelper::responseError("Rating not found!");
            }

            return CommonHelper::responseWithData($rating);
        } catch (\Exception $e) {
            Log::error('Get Delivery Boy Rating Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch rating. Please try again.");
        }
    }

    /**
     * Get all ratings for a delivery boy (Admin Panel)
     */
    public function getRatingsForAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_boy_id' => 'required|integer|exists:delivery_boys,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 50);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $deliveryBoyId = $request->delivery_boy_id;

            $ratings = DeliveryBoyRating::with('user', 'order', 'deliveryBoy')
                ->where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->avg('rate');

            $ratingsData = [
                'average_rating' => round($averageRating, 2),
                'total_ratings' => $total,
                'rating_list' => $ratings->orderBy($sort, $order)
                    ->skip($offset)
                    ->take($limit)
                    ->get()
            ];

            return CommonHelper::responseWithData($ratingsData, $total);
        } catch (\Exception $e) {
            Log::error('Get Delivery Boy Ratings For Admin Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Update delivery boy's average rating and total ratings count
     */
    private function updateDeliveryBoyAverageRating($deliveryBoyId)
    {
        try {
            $ratings = DeliveryBoyRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('status', 1)
                ->get();

            $totalRatings = $ratings->count();
            $averageRating = $totalRatings > 0 ? round($ratings->avg('rate'), 2) : 0.00;

            $deliveryBoy = DeliveryBoy::find($deliveryBoyId);
            if ($deliveryBoy) {
                $deliveryBoy->average_rating = $averageRating;
                $deliveryBoy->total_ratings = $totalRatings;
                $deliveryBoy->save();
            }
        } catch (\Exception $e) {
            Log::error('Update Delivery Boy Average Rating Error: ' . $e->getMessage());
        }
    }
}
