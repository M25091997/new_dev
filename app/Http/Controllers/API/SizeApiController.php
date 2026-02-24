<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Helpers\CommonHelper;

class SizeApiController extends Controller
{
    public function list(Request $request)
    {
        $limit = $request->input('per_page', 10); // Default items per page
        $page = $request->input('page', 1); // Default to first page
        $offset = ($page - 1) * $limit; // Calculate offset
        $search = $request->get('search', '');

        $query = Size::query();

        if (!empty($search)) {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $total = $query->count();
        $sizes = $query->offset($offset)->limit($limit)->get();

        if (!empty($sizes)) {
            return CommonHelper::responseWithData($sizes, $total);
        } else {
            return CommonHelper::responseError(__('no_sizes_found'));
        }
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'size_code' => 'required|string'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $size = Size::where('name', $request->name)->first();
        if ($size) {
            return CommonHelper::responseError(__('size_already_exists'));
        }

        $size = new Size();
        $size->name = $request->name;
        $size->size_code = $request->size_code;
        $size->status = 1;
        $size->save();

        return CommonHelper::responseSuccess(__('size_added_successfully'));
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sizes,id',
            'name' => 'required|string|max:255',
            'size_code' => 'required|string',
            'status' => 'nullable|in:0,1'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $size = Size::find($request->id);
        if (!$size) {
            return CommonHelper::responseError(__('size_not_found'));
        }

        $size->name = $request->name;
        $size->size_code = $request->size_code;
        $size->status = $request->has('status') ? $request->status : $size->status;
        $size->save();

        return CommonHelper::responseSuccess(__('size_updated_successfully'));
    }

    public function delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sizes,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $size = Size::find($request->id);
        if (!$size) {
            return CommonHelper::responseError(__('size_not_found'));
        }

        $size->delete();

        return CommonHelper::responseSuccess(__('size_deleted_successfully'));
    }
} 