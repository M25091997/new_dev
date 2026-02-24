<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\CustomerRating;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderStatusList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CustomerRatingApiController extends Controller
{
    /**
     * Save customer rating by delivery boy
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'order_id' => 'required|integer|exists:orders,id',
            'rate' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Get authenticated delivery boy
            $deliveryBoy = auth()->user()->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found!");
            }

            $deliveryBoyId = $deliveryBoy->id;

            // Verify order exists and belongs to the user
            $order = Order::find($request->order_id);
            if (!$order) {
                return CommonHelper::responseError("Order not found!");
            }

            // Check if order belongs to the user
            if ($order->user_id != $request->user_id) {
                return CommonHelper::responseError("Order does not belong to this customer!");
            }

            // Check if order is delivered
            if ($order->active_status != OrderStatusList::$delivered) {
                return CommonHelper::responseError("You can only rate customer after order is delivered!");
            }

            // Check if delivery boy was assigned to this order
            if ($order->delivery_boy_id != $deliveryBoyId) {
                return CommonHelper::responseError("You are not assigned to this order!");
            }

            // Check if rating already exists for this order
            $existingRating = CustomerRating::where('delivery_boy_id', $deliveryBoyId)
                ->where('user_id', $request->user_id)
                ->where('order_id', $request->order_id)
                ->first();

            if ($existingRating) {
                // Update existing rating
                $existingRating->rate = $request->rate;
                $existingRating->review = $request->review ?? null;
                $existingRating->status = 1;
                $existingRating->save();

                // Update customer's average rating
                $this->updateCustomerAverageRating($request->user_id);

                $data = CustomerRating::with('user', 'order')->where('id', $existingRating->id)->first();
                return CommonHelper::responseSuccessWithData("Customer rating updated successfully!", $data);
            } else {
                // Create new rating
                $customerRating = new CustomerRating();
                $customerRating->user_id = $request->user_id;
                $customerRating->delivery_boy_id = $deliveryBoyId;
                $customerRating->order_id = $request->order_id;
                $customerRating->rate = $request->rate;
                $customerRating->review = $request->review ?? null;
                $customerRating->status = 1;
                $customerRating->save();

                // Update customer's average rating
                $this->updateCustomerAverageRating($request->user_id);

                $data = CustomerRating::with('user', 'order')->where('id', $customerRating->id)->first();
                return CommonHelper::responseSuccessWithData("Customer rating saved successfully!", $data);
            }
        } catch (\Exception $e) {
            Log::error('Customer Rating Save Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to save rating. Please try again.");
        }
    }

    /**
     * Get customer rating list
     */
    public function getRatings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 10);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $userId = $request->user_id;

            $ratings = CustomerRating::with('deliveryBoy', 'order')
                ->where('user_id', $userId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->avg('rate');

            // Calculate rating distribution
            $oneStar = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->where('rate', 1)
                ->count();
            $twoStar = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->where('rate', 2)
                ->count();
            $threeStar = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->where('rate', 3)
                ->count();
            $fourStar = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->where('rate', 4)
                ->count();
            $fiveStar = CustomerRating::where('user_id', $userId)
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
            Log::error('Get Customer Ratings Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Get single customer rating by delivery boy for specific order
     */
    public function getRating(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found!");
            }

            $order = Order::find($request->order_id);
            if (!$order) {
                return CommonHelper::responseError("Order not found!");
            }

            $rating = CustomerRating::with('user', 'order')
                ->where('order_id', $request->order_id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->first();

            if (!$rating) {
                return CommonHelper::responseError("Rating not found!");
            }

            return CommonHelper::responseWithData($rating);
        } catch (\Exception $e) {
            Log::error('Get Customer Rating Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch rating. Please try again.");
        }
    }

    /**
     * Get all ratings for a customer (Admin Panel)
     */
    public function getRatingsForAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 50);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $userId = $request->user_id;

            $ratings = CustomerRating::with('deliveryBoy', 'order', 'user')
                ->where('user_id', $userId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = CustomerRating::where('user_id', $userId)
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
            Log::error('Get Customer Ratings For Admin Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Update customer's average rating and total ratings count
     */
    private function updateCustomerAverageRating($userId)
    {
        try {
            $ratings = CustomerRating::where('user_id', $userId)
                ->where('status', 1)
                ->get();

            $totalRatings = $ratings->count();
            $averageRating = $totalRatings > 0 ? round($ratings->avg('rate'), 2) : 0.00;

            $user = User::find($userId);
            if ($user) {
                // Check if rating fields exist, if not we'll add them via migration
                if (Schema::hasColumn('users', 'average_rating')) {
                    $user->average_rating = $averageRating;
                    $user->total_ratings = $totalRatings;
                    $user->save();
                }
            }
        } catch (\Exception $e) {
            Log::error('Update Customer Average Rating Error: ' . $e->getMessage());
        }
    }
}
