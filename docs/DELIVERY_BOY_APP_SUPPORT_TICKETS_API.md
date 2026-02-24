# Delivery Boy App - Support Tickets API

## Quick Reference Guide for Mobile App Developers

This document contains **only the APIs that need to be called from the Delivery Boy mobile app** for support ticket functionality.

---

## Base URL
```
/api/deliveryboy
```

## Authentication
All endpoints require Bearer token in Authorization header:
```
Authorization: Bearer {access_token}
```
Token is obtained after login via `/api/deliveryboy/login`

---

## API Endpoints

### 1. Get Categories (For Dropdown)

**Endpoint:** `GET /api/deliveryboy/support-tickets/categories/main`

**Query Parameters:**
- `applicable_to` (required): Always pass `applicable_to=delivery_boy`

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/categories/main?applicable_to=delivery_boy
```

**Response:**
```json
{
  "status": 1,
  "message": "Main categories retrieved successfully.",
  "data": [
    {
      "id": 1,
      "name": "Payment Issues",
      "icon": "payment-icon",
      "applicable_to": "both",
      "status": 1
    },
    {
      "id": 2,
      "name": "Order Issues",
      "icon": "order-icon",
      "applicable_to": "delivery_boy",
      "status": 1
    }
  ]
}
```

**Important:** Always pass `applicable_to=delivery_boy` to get only delivery boy relevant categories.

---

### 2. Get Subcategories

**Endpoint:** `GET /api/deliveryboy/support-tickets/categories/{parentId}/subcategories`

**Path Parameters:**
- `parentId` (required): Main category ID

**Query Parameters:**
- `applicable_to` (required): Always pass `applicable_to=delivery_boy`

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/categories/1/subcategories?applicable_to=delivery_boy
```

**Response:**
```json
{
  "status": 1,
  "message": "Subcategories retrieved successfully.",
  "data": [
    {
      "id": 4,
      "name": "Payment Not Received",
      "parent_id": 1,
      "applicable_to": "both",
      "status": 1
    }
  ]
}
```

---

### 3. Create Support Ticket

**Endpoint:** `POST /api/deliveryboy/support-tickets/create`

**Request Body:**
```json
{
  "category_id": 1,                    // Required: Category ID (must be delivery_boy or both applicable)
  "subject": "Payment Not Received",    // Required: Max 255 characters
  "description": "I completed 10 orders yesterday but payment is not showing in my account.",  // Required: Min 10 characters
  "phone_number": "9876543210",         // Optional: Max 20 characters
  "priority": "high"                   // Optional: "low", "medium", or "high" (default: "medium")
}
```

**Success Response:**
```json
{
  "status": 1,
  "message": "Support ticket created successfully.",
  "data": {
    "id": 1,
    "delivery_boy_id": 5,
    "category_id": 1,
    "subject": "Payment Not Received",
    "description": "I completed 10 orders yesterday...",
    "phone_number": "9876543210",
    "status": "open",
    "priority": "high",
    "admin_response": null,
    "created_at": "2025-01-21T10:30:00.000000Z",
    "category": {
      "id": 1,
      "name": "Payment Issues",
      "applicable_to": "both"
    }
  }
}
```

**Error Response:**
```json
{
  "status": 0,
  "message": "The category id field is required."
}
```

---

### 4. Get My Tickets (List)

**Endpoint:** `GET /api/deliveryboy/support-tickets/`

**Query Parameters:**
- `limit` (optional): Records per page (default: 10)
- `offset` (optional): Skip records (default: 0)
- `status` (optional): Filter by status - "open", "in_progress", "resolved", "closed"

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/?limit=20&offset=0&status=open
```

**Response:**
```json
{
  "status": 1,
  "data": [
    {
      "id": 1,
      "category_id": 1,
      "subject": "Payment Not Received",
      "description": "I completed 10 orders yesterday...",
      "phone_number": "9876543210",
      "status": "open",
      "priority": "high",
      "admin_response": null,
      "responded_by": null,
      "responded_at": null,
      "created_at": "2025-01-21T10:30:00.000000Z",
      "category": {
        "id": 1,
        "name": "Payment Issues",
        "applicable_to": "both"
      }
    }
  ],
  "total": 1
}
```

---

### 5. Get All My Tickets

**Endpoint:** `GET /api/deliveryboy/support-tickets/all`

**Query Parameters:**
- `limit` (optional): Records per page
- `offset` (optional): Skip records (default: 0)

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/all?limit=50&offset=0
```

**Response:** Same format as endpoint #4

---

### 6. Get Tickets by Status

**Endpoint:** `GET /api/deliveryboy/support-tickets/status/{status}`

**Path Parameters:**
- `status` (required): "open", "in_progress", "resolved", or "closed"

**Query Parameters:**
- `limit` (optional): Records per page
- `offset` (optional): Skip records (default: 0)

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/status/open?limit=20&offset=0
```

**Response:** Same format as endpoint #4

---

### 7. Get Ticket Details

**Endpoint:** `GET /api/deliveryboy/support-tickets/{id}`

**Path Parameters:**
- `id` (required): Ticket ID

**Request Example:**
```javascript
GET /api/deliveryboy/support-tickets/1
```

**Response:**
```json
{
  "status": 1,
  "message": "Ticket details retrieved successfully.",
  "data": {
    "id": 1,
    "delivery_boy_id": 5,
    "category_id": 1,
    "subject": "Payment Not Received",
    "description": "I completed 10 orders yesterday...",
    "phone_number": "9876543210",
    "status": "in_progress",
    "priority": "high",
    "admin_response": "We have checked your account...",
    "responded_by": 1,
    "responded_at": "2025-01-21T12:00:00.000000Z",
    "created_at": "2025-01-21T10:30:00.000000Z",
    "category": {
      "id": 1,
      "name": "Payment Issues",
      "applicable_to": "both"
    },
    "respondedBy": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@example.com"
    }
  }
}
```

---

## Complete Implementation Example

### React Native / Flutter / Native Code

```javascript
// 1. Get Categories (Call this when opening create ticket screen)
const getCategories = async () => {
  const response = await fetch(
    'https://your-domain.com/api/deliveryboy/support-tickets/categories/main?applicable_to=delivery_boy',
    {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      }
    }
  );
  const result = await response.json();
  if (result.status === 1) {
    return result.data; // Use this for dropdown
  }
  throw new Error(result.message);
};

// 2. Get Subcategories (Call this when main category is selected)
const getSubcategories = async (parentId) => {
  const response = await fetch(
    `https://your-domain.com/api/deliveryboy/support-tickets/categories/${parentId}/subcategories?applicable_to=delivery_boy`,
    {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      }
    }
  );
  const result = await response.json();
  if (result.status === 1) {
    return result.data; // Use this for subcategory dropdown
  }
  throw new Error(result.message);
};

// 3. Create Ticket (Call this when form is submitted)
const createTicket = async (ticketData) => {
  const response = await fetch(
    'https://your-domain.com/api/deliveryboy/support-tickets/create',
    {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        category_id: ticketData.categoryId,
        subject: ticketData.subject,
        description: ticketData.description,
        phone_number: ticketData.phoneNumber || null,
        priority: ticketData.priority || 'medium'
      })
    }
  );
  const result = await response.json();
  if (result.status === 1) {
    return result.data; // Show success message
  }
  throw new Error(result.message);
};

// 4. Get My Tickets (Call this for tickets list screen)
const getMyTickets = async (status = null, page = 1, limit = 20) => {
  let url = `https://your-domain.com/api/deliveryboy/support-tickets/?limit=${limit}&offset=${(page - 1) * limit}`;
  if (status) {
    url += `&status=${status}`;
  }
  
  const response = await fetch(url, {
    method: 'GET',
    headers: {
      'Authorization': `Bearer ${accessToken}`,
      'Content-Type': 'application/json',
    }
  });
  const result = await response.json();
  if (result.status === 1) {
    return {
      tickets: result.data,
      total: result.total
    };
  }
  throw new Error(result.message);
};

// 5. Get Ticket Details (Call this when user clicks on a ticket)
const getTicketDetails = async (ticketId) => {
  const response = await fetch(
    `https://your-domain.com/api/deliveryboy/support-tickets/${ticketId}`,
    {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      }
    }
  );
  const result = await response.json();
  if (result.status === 1) {
    return result.data; // Show ticket details
  }
  throw new Error(result.message);
};
```

---

## Field Validation Rules

### Create Ticket Request:
- `category_id`: Required, must exist and be applicable to delivery boy
- `subject`: Required, max 255 characters
- `description`: Required, min 10 characters
- `phone_number`: Optional, max 20 characters
- `priority`: Optional, must be "low", "medium", or "high" (default: "medium")

### Ticket Status Values:
- `"open"`: Newly created, waiting for admin
- `"in_progress"`: Admin is working on it
- `"resolved"`: Issue resolved
- `"closed"`: Ticket closed

### Priority Values:
- `"low"`: Low priority
- `"medium"`: Medium priority (default)
- `"high"`: High priority/urgent

### Category Applicable To:
- `"both"`: Available for sellers and delivery boys
- `"delivery_boy"`: Only for delivery boys
- `"seller"`: Only for sellers (won't appear in delivery boy app)

---

## Error Handling

All endpoints return consistent error format:

```json
{
  "status": 0,
  "message": "Error message here"
}
```

**Common Error Scenarios:**
- `401 Unauthorized`: Invalid or expired token → Redirect to login
- `400 Bad Request`: Validation error → Show error message to user
- `404 Not Found`: Ticket not found → Show "Ticket not found" message

---

## Important Notes for Developers

1. **Always pass `applicable_to=delivery_boy`** when fetching categories
2. **Auto Assignment**: `delivery_boy_id` is automatically set from authenticated user - don't send it
3. **Default Status**: New tickets are created with `status: "open"`
4. **Default Priority**: If not provided, priority defaults to `"medium"`
5. **Category Filtering**: Only show categories where `applicable_to` is `"delivery_boy"` or `"both"` in your UI
6. **Pagination**: Use `limit` and `offset` for pagination (offset = (page - 1) * limit)
7. **Token Management**: Store access token securely and refresh when expired

---

## API Flow for Create Ticket Screen

1. **Screen Load**: Call `GET /categories/main?applicable_to=delivery_boy`
2. **Category Selected**: If category has subcategories, call `GET /categories/{id}/subcategories?applicable_to=delivery_boy`
3. **Form Submit**: Call `POST /support-tickets/create` with form data
4. **Success**: Show success message and redirect to tickets list
5. **Error**: Show error message from API response

---

## API Flow for Tickets List Screen

1. **Screen Load**: Call `GET /support-tickets/?limit=20&offset=0`
2. **Filter by Status**: Call `GET /support-tickets/status/{status}?limit=20&offset=0`
3. **Pagination**: Update `offset` based on page number
4. **Ticket Click**: Navigate to details screen with ticket ID

---

## API Flow for Ticket Details Screen

1. **Screen Load**: Call `GET /support-tickets/{id}`
2. **Display**: Show all ticket information including admin response if available
3. **Refresh**: Allow pull-to-refresh to get latest updates

---

## Testing Checklist

- [ ] Categories API returns only delivery boy applicable categories
- [ ] Create ticket with valid data succeeds
- [ ] Create ticket with invalid category fails
- [ ] Create ticket with short description (< 10 chars) fails
- [ ] List tickets shows all tickets for logged-in delivery boy
- [ ] Filter by status works correctly
- [ ] Pagination works correctly
- [ ] Ticket details shows correct information
- [ ] Error messages are user-friendly
- [ ] Token expiration is handled properly

---

## Support

For API issues or questions, contact the backend development team.

**Last Updated:** January 2025

