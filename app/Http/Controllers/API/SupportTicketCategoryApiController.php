<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\SupportTicketCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportTicketCategoryApiController extends Controller
{
    /**
     * Get all support ticket categories
     */
    public function getCategories(Request $request)
    {
        $limit = $request->input('limit');
        $offset = (($request->input('offset')) - 1) * $limit;
        $filter = $request->input('filter', '');

        $categoriesQuery = SupportTicketCategory::with('parent')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'DESC');

        if ($filter) {
            $categoriesQuery = $categoriesQuery->where(function($query) use ($filter) {
                $query->where('name', 'like', "%{$filter}%")
                      ->orWhere('icon', 'like', "%{$filter}%");
            });
        }

        $total = $categoriesQuery->count();
        
        if (isset($limit) && !is_null($limit)) {
            $categories = $categoriesQuery->skip($offset)->take($limit)->get();
        } else {
            $categories = $categoriesQuery->get();
        }

        if ($categories->isEmpty()) {
            return CommonHelper::responseError('Support category not found.');
        }

        return CommonHelper::responseWithData($categories, $total);
    }

    /**
     * Get main categories only (no parent)
     */
    public function getMainCategories(Request $request)
    {
        $applicableTo = $request->input('applicable_to'); // 'seller', 'delivery_boy', or null for all
        
        $query = SupportTicketCategory::mainCategories()->active();
        
        // Filter by applicable_to if provided
        if ($applicableTo) {
            $query->applicableTo($applicableTo);
        }
        
        $categories = $query->with('subcategories')->get();
        
        if ($categories->isEmpty()) {
            return CommonHelper::responseError('Main categories not found.');
        }

        return CommonHelper::responseWithData($categories);
    }

    /**
     * Get subcategories by parent ID
     */
    public function getSubCategories(Request $request)
    {
        $parent_id = $request->input('parent_id');
        $applicableTo = $request->input('applicable_to'); // 'seller', 'delivery_boy', or null for all
        
        if (!$parent_id) {
            return CommonHelper::responseError('Parent ID is required.');
        }
        
        $query = SupportTicketCategory::where('parent_id', $parent_id)
            ->where('status', 1)
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'DESC');
        
        // Filter by applicable_to if provided
        if ($applicableTo) {
            $query->applicableTo($applicableTo);
        }
        
        $subCategories = $query->get();
        
        if ($subCategories->isEmpty()) {
            return CommonHelper::responseError('Subcategories not found.');
        }
        
        return CommonHelper::responseWithData($subCategories);
    }

    /**
     * Get active categories
     */
    public function getActiveCategories()
    {
        $categories = SupportTicketCategory::active()
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'DESC')
            ->get();
        
        return CommonHelper::responseWithData($categories);
    }

    /**
     * Get single category by ID
     */
    public function show($id)
    {
        $category = SupportTicketCategory::with('parent', 'subcategories')->find($id);
        
        if (!$category) {
            return CommonHelper::responseError('Support category not found.');
        }
        
        return CommonHelper::responseWithData($category);
    }

    /**
     * Save new support ticket category
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:support_ticket_categories,id',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean',
            'applicable_to' => 'nullable|in:seller,delivery_boy,both'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $category = new SupportTicketCategory();
            $category->name = $request->name;
            $category->icon = $request->icon ?? null;
            $category->parent_id = $request->parent_id ?? null;
            $category->order = $request->order ?? 0;
            $category->status = $request->status ?? true;
            $category->applicable_to = $request->applicable_to ?? 'both';
            $category->save();

            return CommonHelper::responseSuccess("Support category saved successfully!");
        } catch (\Exception $e) {
            return CommonHelper::responseError("Failed to save support category: " . $e->getMessage());
        }
    }

    /**
     * Update existing support ticket category
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:support_ticket_categories,id',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:support_ticket_categories,id',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean',
            'applicable_to' => 'nullable|in:seller,delivery_boy,both'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $category = SupportTicketCategory::find($request->id);
            
            if (!$category) {
                return CommonHelper::responseError('Support category not found.');
            }

            // Prevent setting parent_id to itself
            if ($request->parent_id == $category->id) {
                return CommonHelper::responseError('Category cannot be its own parent.');
            }

            $category->name = $request->name;
            $category->icon = $request->icon ?? null;
            $category->parent_id = $request->parent_id ?? null;
            $category->order = $request->order ?? 0;
            $category->status = $request->status ?? true;
            if ($request->has('applicable_to')) {
                $category->applicable_to = $request->applicable_to;
            }
            $category->save();

            return CommonHelper::responseSuccess("Support category updated successfully!");
        } catch (\Exception $e) {
            return CommonHelper::responseError("Failed to update support category: " . $e->getMessage());
        }
    }

    /**
     * Delete support ticket category
     */
    public function delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:support_ticket_categories,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $category = SupportTicketCategory::find($request->id);
            
            if (!$category) {
                return CommonHelper::responseError('Support category not found.');
            }

            // Check if category has subcategories
            if ($category->subcategories()->count() > 0) {
                return CommonHelper::responseError('Cannot delete category with subcategories. Please delete subcategories first.');
            }

            // Check if category has tickets
            if ($category->tickets()->count() > 0) {
                return CommonHelper::responseError('Cannot delete category with associated tickets.');
            }

            $category->delete();

            return CommonHelper::responseSuccess("Support category deleted successfully!");
        } catch (\Exception $e) {
            return CommonHelper::responseError("Failed to delete support category: " . $e->getMessage());
        }
    }

    /**
     * Update category order
     */
    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'categories' => 'required|array',
            'categories.*.id' => 'required|exists:support_ticket_categories,id',
            'categories.*.order' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            DB::beginTransaction();
            
            foreach ($request->categories as $categoryData) {
                SupportTicketCategory::where('id', $categoryData['id'])
                    ->update(['order' => $categoryData['order']]);
            }
            
            DB::commit();
            return CommonHelper::responseSuccess("Category order updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Failed to update category order: " . $e->getMessage());
        }
    }
}

