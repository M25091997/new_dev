<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Models\DeliveryBoySupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryBoySupportTicketController extends Controller
{
    private const ALLOWED_STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    private function deliveryBoyTicketsQuery(int $deliveryBoyId)
    {
        return DeliveryBoySupportTicket::where('delivery_boy_id', $deliveryBoyId)
            ->with([
                'category',
                'respondedBy' => function ($relationQuery) {
                    $relationQuery->selectRaw('id, username as name, email');
                }
            ]);
    }

    private function isValidStatus(?string $status): bool
    {
        return $status ? in_array($status, self::ALLOWED_STATUSES, true) : true;
    }

    /**
     * Get all tickets for authenticated delivery boy
     */
    public function getDeliveryBoyTickets(Request $request)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            // Get delivery boy ID from user's delivery boy relationship
            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy profile not found.');
            }

            $deliveryBoyId = $deliveryBoy->id;
            $limit = $request->input('limit', 10);
            $offset = $request->input('offset', 0);
            $status = $request->input('status'); // optional filter by status

            if (!$this->isValidStatus($status)) {
                return CommonHelper::responseError('Invalid status provided.');
            }

            $query = $this->deliveryBoyTicketsQuery($deliveryBoyId);

            // Filter by status if provided
            if ($status) {
                $query->where('status', $status);
            }

            $total = $query->count();
            
            $tickets = $query->orderBy('created_at', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();

            return CommonHelper::responseWithData($tickets, $total);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get all raised tickets for authenticated delivery boy without status filter
     */
    public function getAllDeliveryBoyTickets(Request $request)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy profile not found.');
            }

            $deliveryBoyId = $deliveryBoy->id;
            $limit = $request->input('limit');
            $offset = (int) $request->input('offset', 0);

            $query = $this->deliveryBoyTicketsQuery($deliveryBoyId);

            $total = $query->count();

            if (!is_null($limit)) {
                $query->offset($offset)->limit((int) $limit);
            }

            $tickets = $query->orderBy('created_at', 'desc')->get();

            return CommonHelper::responseWithData($tickets, $total);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get delivery boy tickets filtered by status (separate endpoint)
     */
    public function getDeliveryBoyTicketsByStatus(Request $request, string $status)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy profile not found.');
            }

            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                return CommonHelper::responseError('Invalid status provided.');
            }

            $deliveryBoyId = $deliveryBoy->id;
            $limit = $request->input('limit');
            $offset = (int) $request->input('offset', 0);

            $query = $this->deliveryBoyTicketsQuery($deliveryBoyId)->where('status', $status);

            $total = $query->count();

            if (!is_null($limit)) {
                $query->offset($offset)->limit((int) $limit);
            }

            $tickets = $query->orderBy('created_at', 'desc')->get();

            return CommonHelper::responseWithData($tickets, $total);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Create a new support ticket
     */
    public function createTicket(Request $request)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy profile not found.');
            }

            // For admin panel, delivery_boy_id can be provided in request
            // For delivery boy app, use authenticated user's delivery boy id
            $deliveryBoyId = $request->input('delivery_boy_id') ?? $deliveryBoy->id;
            
            if (!$deliveryBoyId) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            $validator = Validator::make($request->all(), [
                'delivery_boy_id' => 'nullable|exists:delivery_boys,id',
                'category_id' => 'required|exists:support_ticket_categories,id',
                'subject' => 'required|string|max:255',
                'description' => 'required|string|min:10',
                'phone_number' => 'nullable|string|max:20',
                'priority' => 'nullable|in:low,medium,high',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $ticket = DeliveryBoySupportTicket::create([
                'delivery_boy_id' => $deliveryBoyId,
                'category_id' => $request->category_id,
                'subject' => $request->subject,
                'description' => $request->description,
                'phone_number' => $request->phone_number,
                'priority' => $request->priority ?? 'medium',
                'status' => 'open',
            ]);

            return CommonHelper::responseSuccessWithData('Support ticket created successfully.', $ticket);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Get single ticket details
     */
    public function getTicketDetails(Request $request, $id)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return CommonHelper::responseError('Delivery boy not found.');
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy profile not found.');
            }

            $ticket = $this->deliveryBoyTicketsQuery($deliveryBoy->id)
                ->where('id', $id)
                ->first();

            if (!$ticket) {
                return CommonHelper::responseError('Ticket not found.');
            }

            return CommonHelper::responseSuccessWithData('Ticket details retrieved successfully.', $ticket);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Admin: Get all tickets
     */
    public function getAllTickets(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $offset = $request->input('offset', 0);
            $status = $request->input('status');
            $priority = $request->input('priority');

            $query = DeliveryBoySupportTicket::with([
                'category',
                'deliveryBoy' => function ($relationQuery) {
                    $relationQuery->selectRaw('id, name, mobile');
                },
                'respondedBy' => function ($relationQuery) {
                    $relationQuery->selectRaw('id, username as name, email');
                }
            ]);

            // Filter by status if provided
            if ($status) {
                $query->where('status', $status);
            }

            // Filter by priority if provided
            if ($priority) {
                $query->where('priority', $priority);
            }

            $total = $query->count();
            
            $tickets = $query->orderBy('created_at', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();

            return CommonHelper::responseWithData($tickets, $total);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

    /**
     * Admin: Update ticket status and add response
     */
    public function updateTicket(Request $request, $id)
    {
        try {
            $adminId = auth()->user()->id;

            $validator = Validator::make($request->all(), [
                'status' => 'nullable|in:open,in_progress,resolved,closed',
                'priority' => 'nullable|in:low,medium,high',
                'phone_number' => 'nullable|string|max:20',
                'admin_response' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $ticket = DeliveryBoySupportTicket::find($id);

            if (!$ticket) {
                return CommonHelper::responseError('Ticket not found.');
            }

            $updateData = [];

            if ($request->has('status')) {
                $updateData['status'] = $request->status;
            }

            if ($request->has('priority')) {
                $updateData['priority'] = $request->priority;
            }

            if ($request->has('phone_number')) {
                $updateData['phone_number'] = $request->phone_number;
            }

            if ($request->has('admin_response')) {
                $updateData['admin_response'] = $request->admin_response;
                $updateData['responded_by'] = $adminId;
                $updateData['responded_at'] = now();
            }

            $ticket->update($updateData);

            return CommonHelper::responseSuccessWithData('Ticket updated successfully.', $ticket);
        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }

}

