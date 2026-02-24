<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MaterialController extends Controller
{
    public function list()
    {
        try {
            $materials = Material::orderBy('id', 'DESC')->get();
            return response()->json(['status' => 1, 'data' => $materials]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function save(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:materials,name'
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
            }

            $material = Material::create([
                'name' => $request->name,
                'status' => 1
            ]);

            return response()->json(['status' => 1, 'message' => 'Material saved successfully', 'data' => $material]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function update(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:materials,id',
                'name' => 'required|string|max:255|unique:materials,name,' . $request->id,
                'status' => 'required|in:0,1'
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
            }

            $material = Material::find($request->id);
            $material->update([
                'name' => $request->name,
                'status' => $request->status
            ]);

            return response()->json(['status' => 1, 'message' => 'Material updated successfully', 'data' => $material]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    public function delete($id)
    {
        try {
            $material = Material::find($id);
            if (!$material) {
                return response()->json(['status' => 0, 'message' => 'Material not found']);
            }

            // Check if material is used in any products
            if ($material->products()->count() > 0) {
                return response()->json(['status' => 0, 'message' => 'Cannot delete material as it is used in products']);
            }

            $material->delete();
            return response()->json(['status' => 1, 'message' => 'Material deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }
} 