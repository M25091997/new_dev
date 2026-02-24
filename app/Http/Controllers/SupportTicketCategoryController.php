<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Models\SupportTicketCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupportTicketCategoryController extends Controller
{
    /**
     * Get all categories with subcategories
     */
    public function getCategories(Request $request)
    {
        try {
            $applicableTo = $request->input('applicable_to'); // 'seller', 'delivery_boy', or null for all
            
            $query = SupportTicketCategory::mainCategories()->active();
            
            // Filter by applicable_to if provided
            if ($applicableTo) {
                $query->applicableTo($applicableTo);
            }
            
            $categories = $query->with(['subcategories' => function($query) use ($applicableTo) {
                $query->active()->orderBy('order');
                if ($applicableTo) {
                    $query->applicableTo($applicableTo);
                }
            }])->get();

            return CommonHelper::responseSuccessWithData('Categories retrieved successfully.', $categories);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get all categories (for admin management)
     */
    public function getAllCategories(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $offset = $request->input('offset', 0);
            $parentId = $request->input('parent_id'); // null for main categories

            $query = SupportTicketCategory::query();

            if ($request->has('parent_id')) {
                if ($parentId === 'null' || $parentId === null) {
                    $query->whereNull('parent_id');
                } else {
                    $query->where('parent_id', $parentId);
                }
            }

            $total = $query->count();
            
            $categories = $query->with('parent')
                ->orderBy('order')
                ->offset($offset)
                ->limit($limit)
                ->get();

            return CommonHelper::responseWithData($categories, $total);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get main categories only
     */
    public function getMainCategories(Request $request)
    {
        try {
            $applicableTo = $request->input('applicable_to'); // 'seller', 'delivery_boy', or null for all
            
            $query = SupportTicketCategory::mainCategories()->active();
            
            // Filter by applicable_to if provided
            if ($applicableTo) {
                $query->applicableTo($applicableTo);
            }
            
            $categories = $query->get();
            return CommonHelper::responseSuccessWithData('Main categories retrieved successfully.', $categories);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get subcategories by parent category ID
     */
    public function getSubcategories(Request $request, $parentId)
    {
        try {
            $applicableTo = $request->input('applicable_to'); // 'seller', 'delivery_boy', or null for all
            
            $query = SupportTicketCategory::where('parent_id', $parentId)
                ->active()
                ->orderBy('order');
            
            // Filter by applicable_to if provided
            if ($applicableTo) {
                $query->applicableTo($applicableTo);
            }
            
            $subcategories = $query->get();

            return CommonHelper::responseSuccessWithData('Subcategories retrieved successfully.', $subcategories);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Create new category or subcategory
     */
    public function createCategory(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'icon' => 'nullable|string|max:255',
                'parent_id' => 'nullable|exists:support_ticket_categories,id',
                'order' => 'nullable|integer',
                'status' => 'nullable|boolean',
                'applicable_to' => 'nullable|in:seller,delivery_boy,both',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $category = SupportTicketCategory::create([
                'name' => $request->name,
                'icon' => $request->icon,
                'parent_id' => $request->parent_id,
                'order' => $request->order ?? 0,
                'status' => $request->status ?? 1,
                'applicable_to' => $request->applicable_to ?? 'both',
            ]);

            return CommonHelper::responseSuccessWithData('Category created successfully.', $category);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Save category (for admin panel - create or update)
     */
    public function saveCategory(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'icon' => 'nullable|string|max:255',
                'parent_id' => 'nullable|exists:support_ticket_categories,id',
                'order' => 'nullable|integer',
                'status' => 'nullable|boolean',
                'applicable_to' => 'nullable|in:seller,delivery_boy,both',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $category = SupportTicketCategory::create([
                'name' => $request->name,
                'icon' => $request->icon,
                'parent_id' => $request->parent_id,
                'order' => $request->order ?? 0,
                'status' => $request->status ?? 1,
                'applicable_to' => $request->applicable_to ?? 'both',
            ]);

            return CommonHelper::responseSuccessWithData('Category saved successfully.', $category);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Update category
     */
    public function updateCategory(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'nullable|string|max:255',
                'icon' => 'nullable|string|max:255',
                'parent_id' => 'nullable|exists:support_ticket_categories,id',
                'order' => 'nullable|integer',
                'status' => 'nullable|boolean',
                'applicable_to' => 'nullable|in:seller,delivery_boy,both',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $category = SupportTicketCategory::find($id);

            if (!$category) {
                return CommonHelper::responseError('Category not found.');
            }

            // Prevent setting parent_id to itself
            if ($request->has('parent_id') && $request->parent_id == $id) {
                return CommonHelper::responseError('Category cannot be its own parent.');
            }

            $category->update($request->only(['name', 'icon', 'parent_id', 'order', 'status', 'applicable_to']));

            return CommonHelper::responseSuccessWithData('Category updated successfully.', $category);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Delete category
     */
    public function deleteCategory($id)
    {
        try {
            $category = SupportTicketCategory::find($id);

            if (!$category) {
                return CommonHelper::responseError('Category not found.');
            }

            // Check if category has subcategories
            if ($category->subcategories()->count() > 0) {
                return CommonHelper::responseError('Cannot delete category with subcategories. Delete subcategories first.');
            }

            // Check if category has tickets
            if ($category->tickets()->count() > 0) {
                return CommonHelper::responseError('Cannot delete category with existing tickets.');
            }

            $category->delete();

            return CommonHelper::responseSuccess('Category deleted successfully.');
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Update category order
     */
    public function updateOrder(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'categories' => 'required|array',
                'categories.*.id' => 'required|exists:support_ticket_categories,id',
                'categories.*.order' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            foreach ($request->categories as $cat) {
                SupportTicketCategory::where('id', $cat['id'])->update(['order' => $cat['order']]);
            }

            return CommonHelper::responseSuccess('Category order updated successfully.');
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get categories by order (for drag and drop)
     */
    public function getCategoriesByOrder(Request $request)
    {
        try {
            $parentId = $request->input('parent_id'); // null for main categories
            
            $query = SupportTicketCategory::query();
            
            if ($parentId === null || $parentId === 'null') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
            
            $categories = $query->with('parent')
                ->orderBy('order')
                ->get();
            
            return CommonHelper::responseSuccessWithData('Categories retrieved successfully.', $categories);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }
}

