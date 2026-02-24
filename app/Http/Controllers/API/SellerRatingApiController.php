<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\SellerRating;
use App\Models\Seller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SellerRatingApiController extends Controller
{
    /**
     * Save seller rating by delivery boy
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id',
            'rate' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
            'order_id' => 'nullable|integer|exists:orders,id'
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

            // Check if rating already exists
            $existingRating = SellerRating::where('seller_id', $request->seller_id)
                ->where('delivery_boy_id', $deliveryBoyId)
                ->first();

            if ($existingRating) {
                // Update existing rating
                $existingRating->rate = $request->rate;
                $existingRating->review = $request->review ?? null;
                $existingRating->order_id = $request->order_id ?? null;
                $existingRating->status = 1;
                $existingRating->save();

                // Update seller's average rating
                $this->updateSellerAverageRating($request->seller_id);

                $data = SellerRating::with('seller', 'order')->where('id', $existingRating->id)->first();
                return CommonHelper::responseSuccessWithData("Seller rating updated successfully!", $data);
            } else {
                // Create new rating
                $sellerRating = new SellerRating();
                $sellerRating->seller_id = $request->seller_id;
                $sellerRating->delivery_boy_id = $deliveryBoyId;
                $sellerRating->rate = $request->rate;
                $sellerRating->review = $request->review ?? null;
                $sellerRating->order_id = $request->order_id ?? null;
                $sellerRating->status = 1;
                $sellerRating->save();

                // Update seller's average rating
                $this->updateSellerAverageRating($request->seller_id);

                $data = SellerRating::with('seller', 'order')->where('id', $sellerRating->id)->first();
                return CommonHelper::responseSuccessWithData("Seller rating saved successfully!", $data);
            }
        } catch (\Exception $e) {
            Log::error('Seller Rating Save Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to save rating. Please try again.");
        }
    }

    /**
     * Get seller rating list
     */
    public function getRatings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 10);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $sellerId = $request->seller_id;

            $ratings = SellerRating::with('deliveryBoy', 'order')
                ->where('seller_id', $sellerId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->avg('rate');

            // Calculate rating distribution
            $oneStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 1)
                ->count();
            $twoStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 2)
                ->count();
            $threeStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 3)
                ->count();
            $fourStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 4)
                ->count();
            $fiveStar = SellerRating::where('seller_id', $sellerId)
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
            Log::error('Get Seller Ratings Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Get single seller rating by delivery boy
     */
    public function getRating(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found!");
            }

            $rating = SellerRating::with('seller', 'order')
                ->where('seller_id', $request->seller_id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->first();

            if (!$rating) {
                return CommonHelper::responseError("Rating not found!");
            }

            return CommonHelper::responseWithData($rating);
        } catch (\Exception $e) {
            Log::error('Get Seller Rating Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch rating. Please try again.");
        }
    }

    /**
     * Get seller's own ratings (Seller Panel)
     */
    public function getMyRatings(Request $request)
    {
        try {
            // Get authenticated seller
            $seller = auth()->user()->seller;
            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            $sellerId = $seller->id;
            $limit = $request->get('limit', 10);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $ratings = SellerRating::with('deliveryBoy', 'order')
                ->where('seller_id', $sellerId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->avg('rate');

            // Calculate rating distribution
            $oneStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 1)
                ->count();
            $twoStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 2)
                ->count();
            $threeStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 3)
                ->count();
            $fourStar = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->where('rate', 4)
                ->count();
            $fiveStar = SellerRating::where('seller_id', $sellerId)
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
            Log::error('Get Seller My Ratings Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Get all ratings for a seller (Admin Panel)
     */
    public function getRatingsForAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $limit = $request->get('limit', 50);
            $offset = $request->get('offset', 0);
            $sort = $request->get('sort', 'id');
            $order = $request->get('order', 'DESC');

            $sellerId = $request->seller_id;

            $ratings = SellerRating::with('deliveryBoy', 'order', 'seller')
                ->where('seller_id', $sellerId)
                ->where('status', 1);

            $total = $ratings->count();

            // Calculate average rating
            $averageRating = SellerRating::where('seller_id', $sellerId)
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
            Log::error('Get Seller Ratings For Admin Error: ' . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch ratings. Please try again.");
        }
    }

    /**
     * Update seller's average rating and total ratings count
     */
    private function updateSellerAverageRating($sellerId)
    {
        try {
            $ratings = SellerRating::where('seller_id', $sellerId)
                ->where('status', 1)
                ->get();

            $totalRatings = $ratings->count();
            $averageRating = $totalRatings > 0 ? round($ratings->avg('rate'), 2) : 0.00;

            $seller = Seller::find($sellerId);
            if ($seller) {
                $seller->average_rating = $averageRating;
                $seller->total_ratings = $totalRatings;
                $seller->save();
            }
        } catch (\Exception $e) {
            Log::error('Update Seller Average Rating Error: ' . $e->getMessage());
        }
    }
}
