<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\AppBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AppBannersApiController extends Controller
{
    /**
     * Admin: list all app banners
     */
    public function index()
    {
        $banners = AppBanner::orderBy('type')->orderBy('order')->orderBy('id', 'desc')->get();
        return CommonHelper::responseWithData($banners);
    }

    /**
     * Admin: check if slug is unique for the given type (optional id for edit)
     */
    public function checkSlug(Request $request)
    {
        $slug = $request->query('slug');
        $type = $request->query('type');
        $id   = $request->query('id');

        if (empty($slug) || empty($type)) {
            return CommonHelper::responseError('Slug and type are required.');
        }

        $allowed = array_keys(AppBanner::typeOptions());
        if (!in_array($type, $allowed)) {
            return CommonHelper::responseError('Invalid type.');
        }

        $query = AppBanner::where('slug', $slug)->where('type', $type);
        if (!empty($id)) {
            $query->where('id', '!=', $id);
        }
        $exists = $query->exists();

        return response()->json([
            'status'  => 1,
            'available' => !$exists,
            'message' => $exists ? 'This slug is already used for the selected app type.' : 'Slug is available.',
        ]);
    }

    /**
     * Admin: create banner
     */
    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug'  => 'required|string|max:191',
            'type'  => ['required', Rule::in(array_keys(AppBanner::typeOptions()))],
            'image' => 'required|mimes:jpeg,jpg,png,gif,webp',
            'title' => 'nullable|string|max:255',
            'link'  => 'nullable|string|max:500',
            'order' => 'nullable|integer|min:0',
            'status'=> 'nullable|in:0,1',
        ], [
            'slug.required' => 'Slug is required.',
            'type.in' => 'Type must be customer, delivery_boy or seller.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $exists = AppBanner::where('slug', $request->slug)->where('type', $request->type)->exists();
        if ($exists) {
            return CommonHelper::responseError('This slug is already used for the selected app type. Please use a different slug.');
        }

        $image = '';
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('app_banners', $file, $fileName);
        }

        AppBanner::create([
            'slug'  => $request->slug,
            'image' => $image,
            'type'  => $request->type,
            'title' => $request->title ?? '',
            'link'  => $request->link ?? '',
            'order' => (int) ($request->order ?? 0),
            'status'=> (int) ($request->status ?? 1),
        ]);

        return CommonHelper::responseSuccess('App banner saved successfully.');
    }

    /**
     * Admin: update banner
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'    => 'required|exists:app_banners,id',
            'slug'  => 'required|string|max:191',
            'type'  => ['required', Rule::in(array_keys(AppBanner::typeOptions()))],
            'image' => $request->hasFile('image') ? 'mimes:jpeg,jpg,png,gif,webp' : '',
            'title' => 'nullable|string|max:255',
            'link'  => 'nullable|string|max:500',
            'order' => 'nullable|integer|min:0',
            'status'=> 'nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $banner = AppBanner::findOrFail($request->id);

        $exists = AppBanner::where('slug', $request->slug)
            ->where('type', $request->type)
            ->where('id', '!=', $request->id)
            ->exists();
        if ($exists) {
            return CommonHelper::responseError('This slug is already used for the selected app type. Please use a different slug.');
        }

        if ($request->hasFile('image')) {
            @Storage::disk('public')->delete($banner->image);
            $file = $request->file('image');
            $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
            $banner->image = Storage::disk('public')->putFileAs('app_banners', $file, $fileName);
        }

        $banner->slug  = $request->slug;
        $banner->type  = $request->type;
        $banner->title = $request->title ?? $banner->title;
        $banner->link  = $request->link ?? $banner->link;
        $banner->order = (int) ($request->order ?? $banner->order);
        $banner->status= $request->has('status') ? (int) $request->status : $banner->status;
        $banner->save();

        return CommonHelper::responseSuccess('App banner updated successfully.');
    }

    /**
     * Admin: delete banner
     */
    public function delete(Request $request)
    {
        $id = $request->input('id');
        if (empty($id)) {
            return CommonHelper::responseError('ID is required.');
        }
        $banner = AppBanner::find($id);
        if (!$banner) {
            return CommonHelper::responseSuccess('Banner already deleted.');
        }
        @Storage::disk('public')->delete($banner->image);
        $banner->delete();
        return CommonHelper::responseSuccess('App banner deleted successfully.');
    }

    /**
     * Public API: get banners by app type (for customer / delivery_boy / seller apps)
     * GET /api/app_banners?type=customer|delivery_boy|seller
     * Optional: ?slug=xxx to get a single banner by slug for that type
     */
    public function getByType(Request $request)
    {
        $type = $request->query('type');
        $slug = $request->query('slug');
        $allowed = [AppBanner::TYPE_CUSTOMER, AppBanner::TYPE_DELIVERY_BOY, AppBanner::TYPE_SELLER];
        if (empty($type) || !in_array($type, $allowed)) {
            return CommonHelper::responseError('Valid type is required: customer, delivery_boy or seller.');
        }

        $query = AppBanner::where('type', $type)->where('status', 1);

        if (!empty($slug)) {
            $banner = $query->where('slug', $slug)->first(['id', 'slug', 'image', 'title', 'link', 'order', 'type']);
            return CommonHelper::responseWithData($banner);
        }

        $banners = $query->orderBy('order')->orderBy('id', 'desc')
            ->get(['id', 'slug', 'image', 'title', 'link', 'order', 'type']);

        return CommonHelper::responseWithData($banners);
    }
}
