<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\SellerOrderActionHistory;
use App\Models\Seller;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SellerOrderActionHistoryApiController extends Controller
{
    /**
     * List seller order action history (accept / reject / modified) for admin panel.
     */
    public function getHistory(Request $request)
    {
        $query = SellerOrderActionHistory::with(['seller:id,name,mobile,store_name', 'order:id,orders_id,final_total'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('seller_id')) {
            $query->where('seller_id', $request->seller_id);
        }
        if ($request->filled('action') && in_array($request->action, ['accept', 'reject', 'modified'])) {
            $query->where('action', $request->action);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        }

        $perPage = (int) $request->get('per_page', 20);
        $perPage = min(max($perPage, 1), 100);
        $list = $query->paginate($perPage);

        $payload = [
            'list' => $list->items(),
            'total' => $list->total(),
            'current_page' => $list->currentPage(),
            'per_page' => $list->perPage(),
        ];
        return CommonHelper::responseWithData($payload, $list->total());
    }

    /**
     * Summary: total accepted, rejected, modified counts and total penalty deducted.
     * Optional seller_id to filter by seller.
     */
    public function summary(Request $request)
    {
        $query = SellerOrderActionHistory::query();

        if ($request->filled('seller_id')) {
            $query->where('seller_id', $request->seller_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        }

        $accepted = (clone $query)->where('action', SellerOrderActionHistory::ACTION_ACCEPT)->count();
        $rejected = (clone $query)->where('action', SellerOrderActionHistory::ACTION_REJECT)->count();
        $modified = (clone $query)->where('action', SellerOrderActionHistory::ACTION_MODIFIED)->count();
        $totalPenalty = (clone $query)->where('penalty_applied', true)->sum('penalty_amount');

        $data = [
            'total_accepted' => $accepted,
            'total_rejected' => $rejected,
            'total_modified' => $modified,
            'total_penalty_deducted' => round((float) $totalPenalty, 2),
        ];

        return CommonHelper::responseWithData($data);
    }

    /**
     * Get list of sellers for filter dropdown (id, name).
     */
    public function sellersList(Request $request)
    {
        $sellers = Seller::select('id', 'name', 'store_name')->orderBy('name')->get();
        return CommonHelper::responseWithData($sellers);
    }
}
