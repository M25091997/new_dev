<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Helpers\CommonHelper;

class ColorApiController extends Controller
{
    public function list(Request $request)
    {
        $limit = $request->input('per_page', 10); // Default items per page
        $page = $request->input('page', 1); // Default to first page
        $offset = ($page - 1) * $limit; // Calculate offset
        $search = $request->get('search', '');

        $query = Color::query();

        if (!empty($search)) {
            $query->where('name', 'LIKE', "%{$search}%");
        }
        
        $query->orderBy('id', 'desc');

        $total = $query->count();
        $colors = $query->offset($offset)->limit($limit)->get();

        // Normalize color codes for consistent display
        $colors->transform(function ($color) {
            $color->color_code = $this->normalizeColorCode($color->color_code);
            return $color;
        });

        if (!empty($colors)) {
            return CommonHelper::responseWithData($colors, $total);
        } else {
            return CommonHelper::responseError(__('no_colors_found'));
        }
    }

    private function normalizeColorCode($colorCode)
    {
        // If it's already a JSON array, return as is
        if (is_string($colorCode) && strpos($colorCode, '[') === 0) {
            try {
                $decoded = json_decode($colorCode, true);
                if (is_array($decoded)) {
                    return json_encode($decoded);
                }
            } catch (\Exception $e) {
                // If JSON decode fails, treat as single color
            }
        }
        
        // If it's a single color code, wrap it in JSON array
        if (is_string($colorCode) && preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCode)) {
            return json_encode([$colorCode]);
        }
        
        // Return as is if it doesn't match expected formats
        return $colorCode;
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'color_code' => 'required|string'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        
        // $color = Color::where('name', $request->name)->first();
        // if ($color) {
        //     return CommonHelper::responseError(__('color_already_exists'));
        // }
        
        // Check if color_code is JSON array (multiple color codes)
        $colorCodeData = $request->color_code;
        try {
            $decodedColorCodes = json_decode($colorCodeData, true);
            if (is_array($decodedColorCodes)) {
                // Validate each color code in the array
                foreach ($decodedColorCodes as $code) {
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $code)) {
                        return CommonHelper::responseError(__('invalid_color_code_format'));
                    }
                }
                $colorCodeData = json_encode($decodedColorCodes);
            } else {
                // Single color code - validate format
                if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCodeData)) {
                    return CommonHelper::responseError(__('invalid_color_code_format'));
                }
            }
        } catch (\Exception $e) {
            // If not JSON, treat as single color code
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCodeData)) {
                return CommonHelper::responseError(__('invalid_color_code_format'));
            }
        }
        
        $color = new Color();
        $color->name = $request->name;
        $color->color_code = $this->normalizeColorCode($colorCodeData);
        $color->status = 1;
        $color->save();

        return CommonHelper::responseSuccess(__('color_added_successfully'));
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:colors,id',
            'name' => 'required|string|max:255',
            'color_code' => 'required|string',
            'status' => 'nullable|in:0,1'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $color = Color::find($request->id);
        if (!$color) {
            return CommonHelper::responseError(__('color_not_found'));
        }

        // Check if color_code is JSON array (multiple color codes)
        $colorCodeData = $request->color_code;
        try {
            $decodedColorCodes = json_decode($colorCodeData, true);
            if (is_array($decodedColorCodes)) {
                // Validate each color code in the array
                foreach ($decodedColorCodes as $code) {
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $code)) {
                        return CommonHelper::responseError(__('invalid_color_code_format'));
                    }
                }
                $colorCodeData = json_encode($decodedColorCodes);
            } else {
                // Single color code - validate format
                if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCodeData)) {
                    return CommonHelper::responseError(__('invalid_color_code_format'));
                }
            }
        } catch (\Exception $e) {
            // If not JSON, treat as single color code
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCodeData)) {
                return CommonHelper::responseError(__('invalid_color_code_format'));
            }
        }

        $color->name = $request->name;
        $color->color_code = $this->normalizeColorCode($colorCodeData);
        $color->status = $request->has('status') ? $request->status : $color->status;
        $color->save();

        return CommonHelper::responseSuccess(__('color_updated_successfully'));
    }

    public function saveMultiple(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'colors' => 'required|string'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $colorsData = json_decode($request->colors, true);
        
        if (!is_array($colorsData) || empty($colorsData)) {
            return CommonHelper::responseError(__('invalid_colors_data'));
        }

        $savedCount = 0;
        $errors = [];

        foreach ($colorsData as $index => $colorData) {
            // Validate individual color data
            if (!isset($colorData['name']) || !isset($colorData['color_code'])) {
                $errors[] = "Color " . ($index + 1) . ": " . __('name_and_color_code_required');
                continue;
            }

            // Check if color name already exists
            $existingColor = Color::where('name', $colorData['name'])->first();
            if ($existingColor) {
                $errors[] = "Color " . ($index + 1) . ": " . __('color_already_exists');
                continue;
            }

            try {
                $color = new Color();
                $color->name = trim($colorData['name']);
                $color->color_code = trim($colorData['color_code']);
                $color->status = 1;
                $color->save();
                $savedCount++;
            } catch (\Exception $e) {
                $errors[] = "Color " . ($index + 1) . ": " . $e->getMessage();
            }
        }

        if ($savedCount > 0) {
            $message = $savedCount . " " . __('colors_added_successfully');
            if (!empty($errors)) {
                $message .= ". " . __('some_errors_occurred') . ": " . implode(', ', $errors);
            }
            return CommonHelper::responseSuccess($message);
        } else {
            return CommonHelper::responseError(__('no_colors_saved') . ". " . implode(', ', $errors));
        }
    }

    public function delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:colors,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $color = Color::find($request->id);
        if (!$color) {
            return CommonHelper::responseError(__('color_not_found'));
        }

        $color->delete();

        return CommonHelper::responseSuccess(__('color_deleted_successfully'));
    }
} 