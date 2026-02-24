<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\PriceHikeRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Response;

class PriceHikeRuleApiController extends Controller
{
    /**
     * Get all price hike rules
     */
    public function index()
    {
        $rules = PriceHikeRule::orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return CommonHelper::responseWithData($rules);
    }

    /**
     * Get a single price hike rule
     */
    public function show($id)
    {
        $rule = PriceHikeRule::find($id);
        
        if (!$rule) {
            return CommonHelper::responseError('Price hike rule not found');
        }

        return CommonHelper::responseWithData($rule);
    }

    /**
     * Create a new price hike rule
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'min_price' => 'required|numeric|min:0',
            'max_price' => 'required|numeric|min:0|gte:min_price',
            'hike_amount' => 'required|numeric|min:0',
            'is_enabled' => 'sometimes|boolean',
            'apply_to_grocery' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0'
        ], [
            'max_price.gte' => 'Maximum price must be greater than or equal to minimum price'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $rule = PriceHikeRule::create([
            'min_price' => $request->min_price,
            'max_price' => $request->max_price,
            'hike_amount' => $request->hike_amount,
            'is_enabled' => $request->is_enabled ?? 1,
            'apply_to_grocery' => $request->apply_to_grocery ?? 1,
            'sort_order' => $request->sort_order ?? 0
        ]);

        // Clear cache to reload rules
        Cache::forget('price_hike_rules_active');

        return CommonHelper::responseSuccessWithData('Price hike rule created successfully', $rule);
    }

    /**
     * Update a price hike rule
     */
    public function update(Request $request, $id)
    {
        $rule = PriceHikeRule::find($id);
        
        if (!$rule) {
            return CommonHelper::responseError('Price hike rule not found');
        }

        $validator = Validator::make($request->all(), [
            'min_price' => 'sometimes|numeric|min:0',
            'max_price' => 'sometimes|numeric|min:0',
            'hike_amount' => 'sometimes|numeric|min:0',
            'is_enabled' => 'sometimes|boolean',
            'apply_to_grocery' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Validate max_price >= min_price if both are provided
        $minPrice = $request->has('min_price') ? $request->min_price : $rule->min_price;
        $maxPrice = $request->has('max_price') ? $request->max_price : $rule->max_price;
        
        if ($maxPrice < $minPrice) {
            return CommonHelper::responseError('Maximum price must be greater than or equal to minimum price');
        }

        $rule->update($request->only([
            'min_price',
            'max_price',
            'hike_amount',
            'is_enabled',
            'apply_to_grocery',
            'sort_order'
        ]));

        // Clear cache to reload rules
        Cache::forget('price_hike_rules_active');

        return CommonHelper::responseSuccessWithData('Price hike rule updated successfully', $rule);
    }

    /**
     * Delete a price hike rule
     */
    public function destroy($id)
    {
        $rule = PriceHikeRule::find($id);
        
        if (!$rule) {
            return CommonHelper::responseError('Price hike rule not found');
        }

        $rule->delete();

        // Clear cache to reload rules
        Cache::forget('price_hike_rules_active');

        return CommonHelper::responseSuccess('Price hike rule deleted successfully');
    }

    /**
     * Toggle enable/disable status of a rule
     */
    public function toggleStatus($id)
    {
        $rule = PriceHikeRule::find($id);
        
        if (!$rule) {
            return CommonHelper::responseError('Price hike rule not found');
        }

        $rule->is_enabled = $rule->is_enabled == 1 ? 0 : 1;
        $rule->save();

        // Clear cache to reload rules
        Cache::forget('price_hike_rules_active');

        return CommonHelper::responseSuccessWithData(
            'Price hike rule status updated successfully',
            ['is_enabled' => $rule->is_enabled]
        );
    }
}
