<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Seller;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CategoryApiController extends Controller
{
    /*public function index(Request $request){}*/

    public function getCategories(Request $request){
        $limit = $request->input('limit'); // Default items per page
        $offset = (($request->input('offset'))-1)*$limit; // Default page
        $filter = $request->input('filter', ''); // Filter query
    
        if(isset(auth()->user()->seller->id) && auth()->user()->seller->id != null && auth()->user()->role_id == 3){
            $seller = auth()->user()->seller;
            $categoriesQuery = Category::whereIn('id', explode(",", $seller->categories))
                ->orderBy('order', 'ASC')
                ->orderBy('id', 'DESC');
        } else {
            $categoriesQuery = Category::orderBy('order', 'ASC')
                ->orderBy('id', 'DESC');
        }
        
        if ($filter) {
            $categoriesQuery = $categoriesQuery->where(function($query) use ($filter) {
                $query->where('name', 'like', "%{$filter}%")
                      ->orWhere('subtitle', 'like', "%{$filter}%");
            });
        }
        $total = $categoriesQuery->count();
        if (isset($limit) && !is_null($limit)) {
            $categories = $categoriesQuery->skip($offset)->take($limit)->get();
        } else {
            $categories = $categoriesQuery->get();
        }
    
        if($categories->isEmpty()){
            return CommonHelper::responseError('Category not found.');
        }
    
        return CommonHelper::responseWithData($categories, $total);
    }

    public function getActiveCategories(){
        $categories = Category::where('status', 1)->orderBy('id','ASC')->get()->toArray();
        return CommonHelper::responseWithData($categories);
    }
    public function getMainCategories(Request $request){
        $categories = CommonHelper::getMainCategories($request);
        $total = $categories->count();
        if(empty($categories)){
            return  CommonHelper::responseError('Category not found.');
        }
        return CommonHelper::responseWithData($categories,$total);
    }


    public function getAllCategories(){
        $categories = Category::orderBy('id','ASC')->get();
        return CommonHelper::responseWithData($categories);
    }

    public function getSubCategories(Request $request){
        $parent_id = $request->input('parent_id');
        
        if(!$parent_id){
            return CommonHelper::responseError('Parent ID is required.');
        }
        
        $subCategories = Category::where('parent_id', $parent_id)
                                ->where('status', 1)
                                ->orderBy('id', 'DESC')
                                ->get();
        
        if($subCategories->isEmpty()){
            return CommonHelper::responseError('Subcategories not found.');
        }
        
        return CommonHelper::responseWithData($subCategories);
    }
    public function getCategoriesByRowOrder(){
        $categories = Category::where('parent_id', 0)
            ->where('row_order', '>', 0)
            ->orderBy('row_order', 'ASC')
            ->get();
        return CommonHelper::responseWithData($categories);
    }
    public function save(Request $request){
        // \Log::info('Save : ',[$request->all()]);
        $validator = Validator::make($request->all(),[
            'name' => 'required',
            'subtitle' => 'required',
            'image' => 'required|mimes:jpeg,jpg,png,gif'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Generate slug from the title
        $slug = Str::slug($request->name);

        // Check for uniqueness
        $count = Category::where('slug', $slug)->count();
        if ($count > 0) {
            // Append a number to make the slug unique
            $slug .= '-' . ($count + 1);
        }

        $category = new Category();
        $category->name = $request->name;
        $category->subtitle = $request->subtitle;
        $category->slug = $slug;
        $image = '';
        if($request->hasFile('image')){
            $file = $request->file('image');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('categories', $file, $fileName);
        }
        $category->image = $image;
        
        // Handle banner upload
        $banner = '';
        if($request->hasFile('banner')){
            $file = $request->file('banner');
            $fileName = 'banner_'.time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $banner = Storage::disk('public')->putFileAs('categories/banners', $file, $fileName);
        }
        $category->banner = $banner;
        
        // Handle mobile banner upload
        $banner_mobile = '';
        if($request->hasFile('banner_mobile')){
            $file = $request->file('banner_mobile');
            $fileName = 'banner_mobile_'.time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $banner_mobile = Storage::disk('public')->putFileAs('categories/banners', $file, $fileName);
        }
        $category->banner_mobile = $banner_mobile;
        
        $category->web_image = '';
        $category->status = 1;
        $category->parent_id = $request->parent_id;
        $category->save();
        return CommonHelper::responseSuccess("Category Saved Successfully!");
    }
    public function update(Request $request){
        $validator = Validator::make($request->all(),[
            'name' => 'required',
            'subtitle' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        if(isset($request->id)){
            $category = Category::find($request->id);
           
            $newSlug = Str::slug($request->name);
            $count = Category::where('slug', $newSlug)->where('id', '!=', $category->id) ->count();

            if ($count > 0) {
                $newSlug .= '-' . ($count + 1);
            }

            $category->name = $request->name;
            $category->subtitle = $request->subtitle;
            $category->status = $request->status;
            $category->slug = $newSlug;
            $category->parent_id = $request->parent_id;
            if($request->hasFile('image')){
                @Storage::disk('public')->delete($category->image);
                $file = $request->file('image');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('categories', $file, $fileName);
                $category->image = $image;
            }
            
            // Handle banner upload
            if($request->hasFile('banner')){
                @Storage::disk('public')->delete($category->banner);
                $file = $request->file('banner');
                $fileName = 'banner_'.time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $banner = Storage::disk('public')->putFileAs('categories/banners', $file, $fileName);
                $category->banner = $banner;
            }
            
            // Handle mobile banner upload
            if($request->hasFile('banner_mobile')){
                @Storage::disk('public')->delete($category->banner_mobile);
                $file = $request->file('banner_mobile');
                $fileName = 'banner_mobile_'.time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $banner_mobile = Storage::disk('public')->putFileAs('categories/banners', $file, $fileName);
                $category->banner_mobile = $banner_mobile;
            }
            $category->save();
        }
        
        return CommonHelper::responseSuccess("Category Updated Successfully!");
    }
    public function delete(Request $request){
        if(isset($request->id)){
            $category = Category::find($request->id);
            if($category){
                @Storage::disk('public')->delete($category->image);
                @Storage::disk('public')->delete($category->banner);
                @Storage::disk('public')->delete($category->banner_mobile);
                $category->delete();
                return CommonHelper::responseSuccess("Category Deleted Successfully!");
            }else{
                return CommonHelper::responseSuccess("Category Already Deleted!");
            }
        }
    }


    public function getOptions(Request  $request){
        echo"<option value='0' selected >Select Category</option>";
        $options = CommonHelper::categoryTree(0,'',null,array(), false,array(),$request->exclude_id,0);
    }

    public function updateCategoriesOrder(Request $request){
        $categories = $request->all();
        foreach ($categories as $key => $category){
            $data = Category::find($category["id"]);
            $data->row_order = $category["row_order"];
            $data->save();
        }
        return CommonHelper::responseSuccess("Category Order Updated Successfully!");
    }
    public function countProductCategoryWise(){
        $categories = Category::select('id','name',DB::raw('(SELECT count(id) from `products` WHERE products.category_id = categories.id) AS product_count'))
            ->orderBy('id','ASC')->get();
        return CommonHelper::responseWithData($categories);
    }

    public function getSellerCategories(Request $request){
        //$categories = CommonHelper::getSellerCategories($request->seller_id);
        //return CommonHelper::responseWithData($categories);

        CommonHelper::categoryTree(0,'',null,array(), false,array(),'', $request->seller_id);
    }
    
    public function show($id){
        $category = Category::find($id);
        if(!$category){
            return CommonHelper::responseError('Category not found.');
        }
        
        // Check if this category should show specifications
        $shouldShowSpecifications = false;
        
        // 1. Direct electronics category (ID 74)
        if ($category->id == 74) {
            $shouldShowSpecifications = true;
        }
        // 2. Parent category is electronics (ID 74)
        elseif ($category->parent_id == 74) {
            $shouldShowSpecifications = true;
        }
        // 3. Category has subcategories
        elseif ($category->has_child) {
            $shouldShowSpecifications = true;
        }
        // 4. Uncomment below if you want to show for all categories
        // else {
        //     $shouldShowSpecifications = true;
        // }
        
        // Add the computed field to the response
        $category->should_show_specifications = $shouldShowSpecifications;
        
        return CommonHelper::responseWithData($category);
    }
    
    public function checkElectronicsRelation($categoryId){
        // Check if the given category is related to electronics (ID 74)
        $isRelatedToElectronics = false;
        
        // 1. Direct electronics category (ID 74)
        if ($categoryId == 74) {
            $isRelatedToElectronics = true;
        } else {
            // 2. Check if it's a child of electronics by traversing up the parent chain
            $category = Category::find($categoryId);
            if ($category) {
                $currentCategory = $category;
                
                // Traverse up the parent chain to check if any parent is electronics (ID 74)
                while ($currentCategory && $currentCategory->parent_id != 0) {
                    if ($currentCategory->parent_id == 74) {
                        $isRelatedToElectronics = true;
                        break;
                    }
                    $currentCategory = Category::find($currentCategory->parent_id);
                }
            }
        }
        
        return CommonHelper::responseWithData([
            'category_id' => $categoryId,
            'is_electronics_related' => $isRelatedToElectronics
        ]);
    }
    public function checkSlug(Request $request, $slug)
    {
        try {
            // Query the database to count the documents that match the slug pattern
            $existingDocumentCount = Category::where('slug', 'like', $slug . '%')->count();

            // Construct the response data
            $responseData = [
                'unique' => $existingDocumentCount === 0,
                'count' => $existingDocumentCount
            ];

            // Return the response as JSON
            return response()->json($responseData);
        } catch (\Exception $e) {
            // Log the error
            \Log::error('Error checking slug uniqueness: ' . $e->getMessage());

            // Return an error response
            return response()->json(['error' => 'An error occurred while checking slug uniqueness'], 500);
        }
    }

    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'categories' => 'required|array',
            'categories.*.id' => 'required|exists:categories,id',
            'categories.*.order' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            DB::beginTransaction();
            
            foreach ($request->categories as $categoryData) {
                Category::where('id', $categoryData['id'])
                    ->update(['order' => $categoryData['order']]);
            }
            
            DB::commit();
            return CommonHelper::responseSuccess("Category order updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Failed to update category order: " . $e->getMessage());
        }
    }

    public function getAllCategoriesForClone()
    {
        try {
            $categories = Category::where('status', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->makeHidden(['has_child', 'has_active_child']); // Hide accessors that cause infinite loop
            
            if($categories->isEmpty()){
                return CommonHelper::responseError('No categories found.');
            }
    
            return CommonHelper::responseWithData($categories);
        } catch (\Exception $e) {
            return CommonHelper::responseError('Something went wrong!');
        }
    }

    public function testCategories()
    {
        try {
            // Simple test to check if the API is working
            $count = Category::count();
            return response()->json([
                'status' => 1,
                'message' => 'API is working',
                'total_categories' => $count,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            \Log::error('Test Categories API Error: ' . $e->getMessage());
            return response()->json([
                'status' => 0,
                'message' => 'API Error: ' . $e->getMessage(),
                'timestamp' => now()
            ], 500);
        }
    }

    public function simpleTest()
    {
        try {
            return response()->json([
                'status' => 1,
                'message' => 'Basic API endpoint is working',
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Basic API Error: ' . $e->getMessage(),
                'timestamp' => now()
            ], 500);
        }
    }
}
