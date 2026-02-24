# Delivery Boy Return Requests API Documentation

## Overview
This API allows delivery boys to view and process return requests assigned to them. When a return request is approved by admin, a delivery boy is assigned and receives a notification.

## Base URL
```
/api/deliveryboy
```

## Authentication
All endpoints require authentication using Bearer token in the Authorization header:
```
Authorization: Bearer {token}
```

---

## Endpoints

### 1. Get My Return Requests

Get all return requests assigned to the authenticated delivery boy.

**Endpoint:** `POST /api/deliveryboy/return-requests/`

**Request Body:**
```json
{
  "status": 2  // Optional: Filter by status (1=Pending, 2=Approved, 3=Rejected)
}
```

**Response:**
```json
{
  "status": 1,
  "message": "Return requests retrieved successfully",
  "data": [
    {
      "id": 1,
      "order_id": 123,
      "order_item_id": 456,
      "status": 2,
      "status_text": "Approved",
      "reason": "Product damaged",
      "remarks": "Admin remarks",
      "video_url": "https://example.com/video.mp4",
      "scheduled_pickup_date": "2025-01-20 10:00:00",
      "actual_pickup_date": null,
      "created_at": "2025-01-15 14:30:00",
      "customer": {
        "id": 10,
        "name": "John Doe",
        "mobile": "9876543210"
      },
      "order": {
        "id": 123,
        "order_number": "ORD-12345",
        "status": 6
      },
      "product": {
        "name": "Product Name",
        "variant_name": "Variant Name",
        "quantity": 1,
        "price": 500.00,
        "sub_total": 500.00
      },
      "customer_address": {
        "address": "123 Main St, City",
        "latitude": 28.6139,
        "longitude": 77.2090
      }
    }
  ]
}
```

**Status Codes:**
- `200` - Success
- `401` - Unauthorized
- `500` - Server Error

---

### 2. Get Return Request Details

Get detailed information about a specific return request.

**Endpoint:** `POST /api/deliveryboy/return-requests/{id}/details`

**Request Body:**
```json
{
  "return_request_id": 1
}
```

**Response:**
```json
{
  "status": 1,
  "message": "Return request details retrieved successfully",
  "data": {
    "id": 1,
    "order_id": 123,
    "order_item_id": 456,
    "status": 2,
    "status_text": "Approved",
    "request_status": "accepted",
    "reason": "Product damaged",
    "remarks": "Admin remarks",
    "video_url": "https://example.com/video.mp4",
    "scheduled_pickup_date": "2025-01-20 10:00:00",
    "actual_pickup_date": null,
    "pickup_notes": null,
    "created_at": "2025-01-15 14:30:00",
    "customer": {
      "id": 10,
      "name": "John Doe",
      "mobile": "9876543210",
      "email": "john@example.com"
    },
    "order": {
      "id": 123,
      "order_number": "ORD-12345",
      "status": 6
    },
    "product": {
      "name": "Product Name",
      "variant_name": "Variant Name",
      "quantity": 1,
      "price": 500.00,
      "sub_total": 500.00
    },
    "customer_address": {
      "address": "123 Main St, City",
      "latitude": 28.6139,
      "longitude": 77.2090
    }
  }
}
```

---

### 3. Process Return Request

Process a return request (pickup, complete, or cancel).

**Endpoint:** `POST /api/deliveryboy/return-requests/process`

**Request Body:**
```json
{
  "return_request_id": 1,
  "action": "picked_up",  // Options: "picked_up", "completed", "cancelled"
  "pickup_notes": "Product picked up successfully"  // Optional
}
```

**Actions:**
- `picked_up` - Mark product as picked up from customer
- `completed` - Mark return as completed (product delivered back to seller/warehouse)
- `cancelled` - Cancel the return request

**Response:**
```json
{
  "status": 1,
  "message": "Return product picked up successfully!"
}
```

**Status Codes:**
- `200` - Success
- `400` - Bad Request (validation error)
- `401` - Unauthorized
- `404` - Return request not found
- `403` - Return request not assigned to you
- `500` - Server Error

**Error Response:**
```json
{
  "status": 0,
  "message": "This return request is not assigned to you"
}
```

---

## Notification Flow

### When Delivery Boy is Assigned

When admin approves a return request and assigns a delivery boy:

1. **Notification is sent** to the delivery boy with:
   - Title: "New Return Request Assigned - #{return_request_id}"
   - Message: "You have been assigned a return pickup request. Order #{order_id}. Product: {product_name}"
   - Type: `return_request_assigned`

2. **Notification Data:**
```json
{
  "return_request_id": 1,
  "order_id": 123,
  "order_item_id": 456,
  "product_name": "Product Name",
  "type": "return_request_assigned"
}
```

3. **Notification is saved** in `delivery_boy_notifications` table

---

## Status Flow

1. **Pending** (status = 1) - Return request submitted by customer
2. **Approved** (status = 2) - Admin approves and assigns delivery boy
3. **Rejected** (status = 3) - Admin rejects the return request

**Request Status Flow:**
- `processing` → `seller_verification` → `accepted` → `scheduled` → `pickup_scheduled` → `picked_up` → `completed`

---

## Example Usage

### Get All Return Requests
```bash
curl -X POST https://your-domain.com/api/deliveryboy/return-requests/ \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"status": 2}'
```

### Get Return Request Details
```bash
curl -X POST https://your-domain.com/api/deliveryboy/return-requests/1/details \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{"return_request_id": 1}'
```

### Process Return Request (Pickup)
```bash
curl -X POST https://your-domain.com/api/deliveryboy/return-requests/process \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "return_request_id": 1,
    "action": "picked_up",
    "pickup_notes": "Product picked up from customer location"
  }'
```

### Complete Return Request
```bash
curl -X POST https://your-domain.com/api/deliveryboy/return-requests/process \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "return_request_id": 1,
    "action": "completed",
    "pickup_notes": "Product delivered to warehouse"
  }'
```

---

## Admin Panel Integration

### View Return Requests with Delivery Boy Info

In the admin panel (`/return-requests`), you can now see:
- **Delivery Boy Column** - Shows assigned delivery boy name and mobile
- **Pickup Status** - Shows if product has been picked up with timestamp
- **Assignment** - When approving return request, admin can assign delivery boy

### Assign Delivery Boy

1. Go to Return Requests page
2. Click "Edit" on a return request
3. Select status as "Approve"
4. Select delivery boy from dropdown
5. Save - Delivery boy will receive notification automatically

---

## Notes

- Only return requests assigned to the authenticated delivery boy are accessible
- Delivery boy must be online (`is_available = 1`) to receive notifications
- Product must be picked up before marking as completed
- All timestamps are in server timezone (Asia/Kolkata)

---

## Error Handling

Common errors and solutions:

1. **"Unauthorized"** - Check if token is valid and not expired
2. **"Delivery boy not found"** - User profile is not linked to delivery boy
3. **"Return request not found or not assigned to you"** - Return request doesn't exist or assigned to another delivery boy
4. **"Product must be picked up before marking as completed"** - Use `picked_up` action first, then `completed`

---

## Support

For issues or questions, contact the development team.

