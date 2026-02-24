<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductsAttribute;

class ProductsAttributeController extends Controller
{
    public function list(Request $request)
    {
        try {
            $attributes = ProductsAttribute::orderBy('id', 'DESC')->get();
            return response()->json(['status' => 1, 'data' => $attributes]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }

    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|unique:products_attributes,name',
            'label' => 'required',
            'type' => 'required',
            'options' => 'nullable|json',
            'category_ids' => 'nullable|string',
        ]);
        $attribute = ProductsAttribute::create($data);
        return response()->json(['status' => 1, 'message' => 'Attribute created', 'data' => $attribute]);
    }

    public function update(Request $request)
    {
        $attribute = ProductsAttribute::findOrFail($request->id);
        $data = $request->validate([
            'name' => 'required|unique:products_attributes,name,' . $attribute->id,
            'label' => 'required',
            'type' => 'required',
            'options' => 'nullable|json',
            'category_ids' => 'nullable|string',
        ]);
        $attribute->update($data);
        return response()->json(['status' => 1, 'message' => 'Attribute updated', 'data' => $attribute]);
    }

    public function show($id)
    {
        $attribute = ProductsAttribute::findOrFail($id);
        return response()->json($attribute);
    }
}