# Delivery Boy Support Tickets API Documentation

## Overview
This API allows delivery boys to create, view, and manage their support tickets. Delivery boys can raise support tickets for various issues like payment problems, order issues, account problems, etc.

**Category Filtering**: Support ticket categories are filtered based on `applicable_to` field. Delivery boys will only see categories that are set for "delivery_boy" or "both". Always pass `applicable_to=delivery_boy` parameter when fetching categories to ensure you get only relevant categories.

## Base URL
```
/api/deliveryboy
```

## Authentication
All endpoints require authentication using Bearer token in the Authorization header:
```
Authorization: Bearer {token}
```

The token is obtained after successful login via `/api/deliveryboy/login` endpoint.

---

## Endpoints

### 1. Get Support Ticket Categories

Get all main categories available for creating support tickets. This endpoint automatically filters categories based on `applicable_to` field - it returns categories that are set for "delivery_boy" or "both".

**Endpoint:** `GET /api/deliveryboy/support-tickets/categories/main`

**Query Parameters:**
- `applicable_to` (optional): Filter by applicable type - "delivery_boy" (default for this endpoint), "seller", or null for all

**Note:** When calling from delivery boy app, the endpoint automatically returns categories where `applicable_to` is "delivery_boy" or "both". You can explicitly pass `applicable_to=delivery_boy` to ensure only delivery boy categories are returned.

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
      "parent_id": null,
      "order": 1,
      "status": 1,
      "applicable_to": "both",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "updated_at": "2025-01-01T00:00:00.000000Z"
    },
    {
      "id": 2,
      "name": "Order Issues",
      "icon": "order-icon",
      "parent_id": null,
      "order": 2,
      "status": 1,
      "applicable_to": "delivery_boy",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "updated_at": "2025-01-01T00:00:00.000000Z"
    },
    {
      "id": 3,
      "name": "Account Issues",
      "icon": "account-icon",
      "parent_id": null,
      "order": 3,
      "status": 1,
      "applicable_to": "both",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "updated_at": "2025-01-01T00:00:00.000000Z"
    }
  ]
}
```

---

### 2. Get Subcategories

Get subcategories for a specific main category. This endpoint automatically filters subcategories based on `applicable_to` field.

**Endpoint:** `GET /api/deliveryboy/support-tickets/categories/{parentId}/subcategories`

**Path Parameters:**
- `parentId` (required): The ID of the parent category

**Query Parameters:**
- `applicable_to` (optional): Filter by applicable type - "delivery_boy" (default), "seller", or null for all

**Example:**
```
GET /api/deliveryboy/support-tickets/categories/1/subcategories?applicable_to=delivery_boy
```

**Note:** When calling from delivery boy app, pass `applicable_to=delivery_boy` to get only delivery boy applicable subcategories.

**Response:**
```json
{
  "status": 1,
  "message": "Subcategories retrieved successfully.",
  "data": [
    {
      "id": 4,
      "name": "Payment Not Received",
      "icon": "payment-not-received-icon",
      "parent_id": 1,
      "order": 1,
      "status": 1,
      "applicable_to": "both",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "updated_at": "2025-01-01T00:00:00.000000Z"
    },
    {
      "id": 5,
      "name": "Wrong Amount Credited",
      "icon": "wrong-amount-icon",
      "parent_id": 1,
      "order": 2,
      "status": 1,
      "applicable_to": "delivery_boy",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "updated_at": "2025-01-01T00:00:00.000000Z"
    }
  ]
}
```

---

### 3. Get All Categories (with Subcategories)

Get all categories with their subcategories in a hierarchical structure. This endpoint automatically filters categories based on `applicable_to` field.

**Endpoint:** `GET /api/deliveryboy/support-tickets/categories`

**Query Parameters:**
- `applicable_to` (optional): Filter by applicable type - "delivery_boy" (recommended), "seller", or null for all

**Example:**
```
GET /api/deliveryboy/support-tickets/categories?applicable_to=delivery_boy
```

**Note:** For delivery boy app, always pass `applicable_to=delivery_boy` to get only relevant categories.

**Response:**
```json
{
  "status": 1,
  "message": "Categories retrieved successfully.",
  "data": [
    {
      "id": 1,
      "name": "Payment Issues",
      "icon": "payment-icon",
      "parent_id": null,
      "order": 1,
      "status": 1,
      "applicable_to": "both",
      "subcategories": [
        {
          "id": 4,
          "name": "Payment Not Received",
          "parent_id": 1,
          "order": 1,
          "applicable_to": "both"
        },
        {
          "id": 5,
          "name": "Wrong Amount Credited",
          "parent_id": 1,
          "order": 2,
          "applicable_to": "delivery_boy"
        }
      ]
    }
  ]
}
```

---

### 4. Create New Support Ticket

Create a new support ticket for the authenticated delivery boy.

**Endpoint:** `POST /api/deliveryboy/support-tickets/create`

**Request Body:**
```json
{
  "category_id": 1,                    // Required: Support ticket category ID
  "subject": "Payment Not Received",    // Required: Subject of the ticket (max 255 characters)
  "description": "I completed 10 orders yesterday but payment is not showing in my account. Please check and resolve this issue.",  // Required: Detailed description (min 10 characters)
  "phone_number": "9876543210",         // Optional: Contact phone number (max 20 characters)
  "priority": "high"                   // Optional: Priority level - "low", "medium", or "high" (default: "medium")
}
```

**Field Details:**
- `category_id` (required): Must be a valid category ID from `support_ticket_categories` table
- `subject` (required): Brief summary of the issue (max 255 characters)
- `description` (required): Detailed explanation of the issue (minimum 10 characters)
- `phone_number` (optional): Contact number for admin to reach out (max 20 characters)
- `priority` (optional): 
  - `"low"` - Low priority issues
  - `"medium"` - Medium priority (default)
  - `"high"` - High priority/urgent issues

**Success Response (200):**
```json
{
  "status": 1,
  "message": "Support ticket created successfully.",
  "data": {
    "id": 1,
    "delivery_boy_id": 5,
    "category_id": 1,
    "subject": "Payment Not Received",
    "description": "I completed 10 orders yesterday but payment is not showing in my account. Please check and resolve this issue.",
    "phone_number": "9876543210",
    "status": "open",
    "priority": "high",
    "admin_response": null,
    "responded_by": null,
    "responded_at": null,
    "created_at": "2025-01-21T10:30:00.000000Z",
    "updated_at": "2025-01-21T10:30:00.000000Z",
    "category": {
      "id": 1,
      "name": "Payment Issues",
      "icon": "payment-icon",
      "parent_id": null,
      "order": 1,
      "status": 1,
      "applicable_to": "both"
    }
  }
}
```

**Error Responses:**

**Authentication Error:**
```json
{
  "status": 0,
  "message": "Delivery boy not found."
}
```

**Validation Error:**
```json
{
  "status": 0,
  "message": "The category id field is required."
}
```

**Invalid Category:**
```json
{
  "status": 0,
  "message": "The selected category id is invalid."
}
```

**Description Too Short:**
```json
{
  "status": 0,
  "message": "The description must be at least 10 characters."
}
```

**Invalid Priority:**
```json
{
  "status": 0,
  "message": "The selected priority is invalid."
}
```

---

### 5. Get My Support Tickets

Get all support tickets created by the authenticated delivery boy with optional filters.

**Endpoint:** `GET /api/deliveryboy/support-tickets/`

**Query Parameters:**
- `limit` (optional): Number of records per page (default: 10)
- `offset` (optional): Number of records to skip (default: 0)
- `status` (optional): Filter by status - "open", "in_progress", "resolved", or "closed"

**Example:**
```
GET /api/deliveryboy/support-tickets/?limit=20&offset=0&status=open
```

**Response:**
```json
{
  "status": 1,
  "data": [
    {
      "id": 1,
      "delivery_boy_id": 5,
      "category_id": 1,
      "subject": "Payment Not Received",
      "description": "I completed 10 orders yesterday but payment is not showing in my account.",
      "phone_number": "9876543210",
      "status": "open",
      "priority": "high",
      "admin_response": null,
      "responded_by": null,
      "responded_at": null,
      "created_at": "2025-01-21T10:30:00.000000Z",
      "updated_at": "2025-01-21T10:30:00.000000Z",
      "category": {
        "id": 1,
        "name": "Payment Issues",
        "icon": "payment-icon",
        "applicable_to": "both"
      },
      "respondedBy": null
    },
    {
      "id": 2,
      "delivery_boy_id": 5,
      "category_id": 2,
      "subject": "Order Assignment Issue",
      "description": "I am not receiving order assignments even though I am online.",
      "phone_number": null,
      "status": "in_progress",
      "priority": "medium",
      "admin_response": "We are looking into this issue. Will update you soon.",
      "responded_by": 1,
      "responded_at": "2025-01-21T11:00:00.000000Z",
      "created_at": "2025-01-20T09:15:00.000000Z",
      "updated_at": "2025-01-21T11:00:00.000000Z",
      "category": {
        "id": 2,
        "name": "Order Issues",
        "icon": "order-icon",
        "applicable_to": "delivery_boy"
      },
      "respondedBy": {
        "id": 1,
        "name": "Admin User",
        "email": "admin@example.com"
      }
    }
  ],
  "total": 2
}
```

---

### 6. Get All My Support Tickets

Get all support tickets created by the authenticated delivery boy without status filter.

**Endpoint:** `GET /api/deliveryboy/support-tickets/all`

**Query Parameters:**
- `limit` (optional): Number of records per page
- `offset` (optional): Number of records to skip (default: 0)

**Example:**
```
GET /api/deliveryboy/support-tickets/all?limit=50&offset=0
```

**Response:** Same format as endpoint #5

---

### 7. Get Tickets by Status

Get support tickets filtered by a specific status.

**Endpoint:** `GET /api/deliveryboy/support-tickets/status/{status}`

**Path Parameters:**
- `status` (required): One of the following values:
  - `"open"` - Newly created tickets
  - `"in_progress"` - Tickets being handled by admin
  - `"resolved"` - Tickets that have been resolved
  - `"closed"` - Closed tickets

**Query Parameters:**
- `limit` (optional): Number of records per page
- `offset` (optional): Number of records to skip (default: 0)

**Example:**
```
GET /api/deliveryboy/support-tickets/status/open?limit=20&offset=0
```

**Response:** Same format as endpoint #5

---

### 8. Get Ticket Details

Get detailed information about a specific support ticket.

**Endpoint:** `GET /api/deliveryboy/support-tickets/{id}`

**Path Parameters:**
- `id` (required): The ID of the support ticket

**Example:**
```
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
    "description": "I completed 10 orders yesterday but payment is not showing in my account. Please check and resolve this issue.",
    "phone_number": "9876543210",
    "status": "in_progress",
    "priority": "high",
    "admin_response": "We have checked your account and found that the payment was processed. It should reflect in your account within 24 hours. If you still don't see it, please contact us again.",
    "responded_by": 1,
    "responded_at": "2025-01-21T12:00:00.000000Z",
    "created_at": "2025-01-21T10:30:00.000000Z",
    "updated_at": "2025-01-21T12:00:00.000000Z",
    "category": {
      "id": 1,
      "name": "Payment Issues",
      "icon": "payment-icon",
      "parent_id": null,
      "order": 1,
      "status": 1,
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

**Error Response (Ticket Not Found):**
```json
{
  "status": 0,
  "message": "Ticket not found."
}
```

---

## Ticket Status Flow

The support ticket follows this status flow:

```
open → in_progress → resolved → closed
```

- **open**: Newly created ticket, waiting for admin response
- **in_progress**: Admin has started working on the ticket
- **resolved**: Issue has been resolved by admin
- **closed**: Ticket is permanently closed

---

## Priority Levels

- **low**: Low priority issues (can wait)
- **medium**: Medium priority issues (default)
- **high**: High priority/urgent issues (needs immediate attention)

---

## Code Examples

### JavaScript/React Native Example

```javascript
// Create Support Ticket
const createSupportTicket = async (ticketData) => {
  try {
    const response = await fetch('https://your-domain.com/api/deliveryboy/support-tickets/create', {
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
    });
    
    const result = await response.json();
    
    if (result.status === 1) {
      console.log('Ticket created successfully:', result.data);
      return result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error creating ticket:', error);
    throw error;
  }
};

// Get My Tickets
const getMyTickets = async (status = null, limit = 10, offset = 0) => {
  try {
    let url = `https://your-domain.com/api/deliveryboy/support-tickets/?limit=${limit}&offset=${offset}`;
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
      return result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching tickets:', error);
    throw error;
  }
};

// Get Categories (for Delivery Boy)
const getCategories = async () => {
  try {
    // Pass applicable_to=delivery_boy to get only delivery boy relevant categories
    const response = await fetch('https://your-domain.com/api/deliveryboy/support-tickets/categories/main?applicable_to=delivery_boy', {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      }
    });
    
    const result = await response.json();
    
    if (result.status === 1) {
      return result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching categories:', error);
    throw error;
  }
};

// Get Subcategories (for Delivery Boy)
const getSubcategories = async (parentId) => {
  try {
    // Pass applicable_to=delivery_boy to get only delivery boy relevant subcategories
    const response = await fetch(`https://your-domain.com/api/deliveryboy/support-tickets/categories/${parentId}/subcategories?applicable_to=delivery_boy`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      }
    });
    
    const result = await response.json();
    
    if (result.status === 1) {
      return result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching subcategories:', error);
    throw error;
  }
};
```

### cURL Examples

**Create Ticket:**
```bash
curl -X POST "https://your-domain.com/api/deliveryboy/support-tickets/create" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "category_id": 1,
    "subject": "Payment Not Received",
    "description": "I completed 10 orders yesterday but payment is not showing in my account.",
    "phone_number": "9876543210",
    "priority": "high"
  }'
```

**Get My Tickets:**
```bash
curl -X GET "https://your-domain.com/api/deliveryboy/support-tickets/?limit=20&offset=0&status=open" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

**Get Ticket Details:**
```bash
curl -X GET "https://your-domain.com/api/deliveryboy/support-tickets/1" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

**Get Categories (for Delivery Boy):**
```bash
curl -X GET "https://your-domain.com/api/deliveryboy/support-tickets/categories/main?applicable_to=delivery_boy" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

**Get Subcategories (for Delivery Boy):**
```bash
curl -X GET "https://your-domain.com/api/deliveryboy/support-tickets/categories/1/subcategories?applicable_to=delivery_boy" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

---

## Important Notes

1. **Authentication**: All endpoints require a valid Bearer token obtained after delivery boy login.

2. **Auto Assignment**: When creating a ticket, the `delivery_boy_id` is automatically assigned from the authenticated user. You don't need to send it in the request.

3. **Default Values**:
   - New tickets are created with `status: "open"`
   - If `priority` is not provided, it defaults to `"medium"`

4. **Category Validation**: 
   - The `category_id` must exist in the `support_ticket_categories` table and must be active
   - The category must have `applicable_to` set to `"delivery_boy"` or `"both"` to be usable by delivery boys
   - Categories with `applicable_to` set to `"seller"` only will not be available for delivery boys

5. **Category Filtering**: 
   - Always pass `applicable_to=delivery_boy` when fetching categories to get only relevant categories
   - Categories are filtered automatically: you'll only see categories where `applicable_to` is `"delivery_boy"` or `"both"`
   - This ensures delivery boys only see categories meant for them

6. **Description Length**: Minimum 10 characters required for description.

7. **Subject Length**: Maximum 255 characters allowed for subject.

8. **Phone Number**: Optional field, maximum 20 characters.

9. **Response Tracking**: When admin responds to a ticket:
   - `admin_response` field is updated with the response text
   - `responded_by` is set to the admin ID
   - `responded_at` is set to the current timestamp

10. **Category Applicability Types**:
    - `"both"`: Category is available for both sellers and delivery boys (default)
    - `"seller"`: Category is only available for sellers
    - `"delivery_boy"`: Category is only available for delivery boys

---

## Error Handling

All endpoints return a consistent error format:

```json
{
  "status": 0,
  "message": "Error message describing what went wrong"
}
```

Common error scenarios:
- **401 Unauthorized**: Invalid or expired token
- **400 Bad Request**: Validation errors (missing required fields, invalid values)
- **404 Not Found**: Ticket or category not found
- **500 Internal Server Error**: Server-side errors

---

## Best Practices

1. **Always check response status**: Check `status === 1` before processing data
2. **Handle errors gracefully**: Show user-friendly error messages
3. **Validate input**: Validate form inputs before sending API request
4. **Use appropriate priority**: Use "high" only for urgent issues
5. **Provide detailed description**: Include all relevant information in description
6. **Include phone number**: Provide phone number for faster resolution
7. **Check ticket status**: Regularly check ticket status for admin responses

---

---

## Category Applicability Feature

### Overview
Support ticket categories can now be configured to be available for:
- **Seller Only**: Categories visible only to sellers
- **Delivery Boy Only**: Categories visible only to delivery boys  
- **Both**: Categories visible to both sellers and delivery boys (default)

### How It Works

1. **Admin Configuration**: Admin can set `applicable_to` field when creating/editing categories in the admin panel.

2. **Automatic Filtering**: 
   - When delivery boys fetch categories, they automatically get categories where `applicable_to` is `"delivery_boy"` or `"both"`
   - When sellers fetch categories, they automatically get categories where `applicable_to` is `"seller"` or `"both"`

3. **API Usage**:
   - Always pass `applicable_to=delivery_boy` when fetching categories from delivery boy app
   - This ensures you only get categories relevant to delivery boys
   - Example: `GET /api/deliveryboy/support-tickets/categories/main?applicable_to=delivery_boy`

4. **Category Selection**:
   - Only categories with `applicable_to` as `"delivery_boy"` or `"both"` can be used when creating tickets
   - If a delivery boy tries to use a seller-only category, the API will return a validation error

### Response Field
All category responses now include the `applicable_to` field:
```json
{
  "id": 1,
  "name": "Payment Issues",
  "applicable_to": "both",  // "seller", "delivery_boy", or "both"
  ...
}
```

---

## Support

For any issues or questions regarding the API, please contact the support team.

