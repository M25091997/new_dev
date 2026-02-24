<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Warranty;
use Illuminate\Http\Request;

class WarrantyApiController extends Controller
{
    /**
     * Get all active warranties
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWarranties(Request $request)
    {
        $limit = $request->get('limit', 1000);
        $offset = $request->get('offset', 0);
        
        $query = Warranty::where('status', 1)
            ->orderBy('sort_order', 'ASC');
        
        $total = $query->count();
        
        if ($limit > 0) {
            $query->skip($offset)->take($limit);
        }
        
        $warranties = $query->get(['id', 'value', 'label']);
        
        return CommonHelper::responseWithData($warranties, $total);
    }

    /**
     * Get all warranties with pagination and filtering for admin
     * @return \Illuminate\Http\JsonResponse
     */
    public function list(Request $request)
    {
        $limit = $request->input('per_page', 10);
        $offset = (($request->input('page', 0))-1)*$limit;
        $filter = $request->input('filter', '');
    
        $warranties = Warranty::orderBy('sort_order', 'ASC');
        
        if ($filter) {
            $warranties = $warranties->where(function($query) use ($filter) {
                $query->where('label', 'like', "%{$filter}%")
                      ->orWhere('value', 'like', "%{$filter}%");
            });
        }

        $total = $warranties->count();
        $warranties = $warranties->skip($offset)->take($limit)->get();
        
        return CommonHelper::responseWithData($warranties, $total);
    }
}

