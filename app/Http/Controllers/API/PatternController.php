<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pattern;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PatternController extends Controller
{
    public function list()
    {
        try {
            $patterns = Pattern::orderBy('id', 'DESC')->get();
            return response()->json(['status' => 1, 'data' => $patterns]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function save(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:patterns,name'
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
            }

            $pattern = Pattern::create([
                'name' => $request->name,
                'status' => 1
            ]);

            return response()->json(['status' => 1, 'message' => 'Pattern saved successfully', 'data' => $pattern]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function update(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:patterns,id',
                'name' => 'required|string|max:255|unique:patterns,name,' . $request->id,
                'status' => 'required|in:0,1'
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
            }

            $pattern = Pattern::find($request->id);
            $pattern->update([
                'name' => $request->name,
                'status' => $request->status
            ]);

            return response()->json(['status' => 1, 'message' => 'Pattern updated successfully', 'data' => $pattern]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function delete(Request $request)
    {
        try {
            $pattern = Pattern::find($request->id);
            if (!$pattern) {
                return response()->json(['status' => 0, 'message' => 'Pattern not found']);
            }

            // Check if pattern is used in any products
            if ($pattern->products()->count() > 0) {
                return response()->json(['status' => 0, 'message' => 'Cannot delete pattern as it is used in products']);
            }

            $pattern->delete();
            return response()->json(['status' => 1, 'message' => 'Pattern deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }
}
