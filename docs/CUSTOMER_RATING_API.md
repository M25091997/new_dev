# Customer Rating API Documentation

## Overview
This API allows delivery boys to rate customers after order delivery is completed. Each order can be rated only once by the delivery boy assigned to that order.

---

## Base URL
```
/api/delivery_boy/customer_ratings
```

---

## Authentication
All endpoints require **Delivery Boy authentication** using Bearer token.

**Header:**
```
Authorization: Bearer {token}
```

---

## Endpoints

### 1. Save/Update Customer Rating

**Endpoint:** `POST /api/delivery_boy/customer_ratings/save`

**Description:** Delivery boy can rate a customer after order is delivered. If rating already exists for the order, it will be updated.

**Request Body:**
```json
{
    "user_id": 1,              // Required - Customer/User ID
    "order_id": 123,           // Required - Order ID
    "rate": 5,                 // Required - Rating (1-5)
    "review": "Good customer"  // Optional - Review text (max 1000 characters)
}
```

**Validation Rules:**
- `user_id`: Required, must exist in users table
- `order_id`: Required, must exist in orders table
- `rate`: Required, integer between 1 and 5
- `review`: Optional, string, maximum 1000 characters

**Business Rules:**
1. Order must exist
2. Order must belong to the specified user_id
3. Order status must be "Delivered" (status = 6)
4. Delivery boy must be assigned to this order
5. One rating per order (can update existing rating)

**Success Response (200):**
```json
{
    "status": 1,
    "message": "Customer rating saved successfully!",
    "data": {
        "id": 1,
        "user_id": 1,
        "delivery_boy_id": 5,
        "order_id": 123,
        "rate": 5,
        "review": "Good customer",
        "status": 1,
        "created_at": "2025-01-30T10:30:00.000000Z",
        "updated_at": "2025-01-30T10:30:00.000000Z",
        "user": {
            "id": 1,
            "name": "John Doe",
            "mobile": "1234567890",
            "email": "john@example.com",
            "profile": "profile_url"
        },
        "order": {
            "id": 123,
            "orders_id": "ORD123",
            "active_status": 6
        }
    }
}
```

**Error Responses:**

**Order Not Delivered:**
```json
{
    "status": 0,
    "message": "You can only rate customer after order is delivered!"
}
```

**Delivery Boy Not Assigned:**
```json
{
    "status": 0,
    "message": "You are not assigned to this order!"
}
```

**Order Not Found:**
```json
{
    "status": 0,
    "message": "Order not found!"
}
```

**Order Doesn't Belong to Customer:**
```json
{
    "status": 0,
    "message": "Order does not belong to this customer!"
}
```

---

### 2. Get Single Rating

**Endpoint:** `GET /api/delivery_boy/customer_ratings/get`

**Description:** Get rating given by logged-in delivery boy for a specific order.

**Query Parameters:**
- `order_id` (required): Order ID

**Example:**
```
GET /api/delivery_boy/customer_ratings/get?order_id=123
```

**Success Response (200):**
```json
{
    "status": 1,
    "data": {
        "id": 1,
        "user_id": 1,
        "delivery_boy_id": 5,
        "order_id": 123,
        "rate": 5,
        "review": "Good customer",
        "status": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "mobile": "1234567890",
            "email": "john@example.com",
            "profile": "profile_url"
        },
        "order": {
            "id": 123,
            "orders_id": "ORD123",
            "active_status": 6
        }
    }
}
```

**Error Response:**
```json
{
    "status": 0,
    "message": "Rating not found!"
}
```

---

### 3. Get Customer Ratings List

**Endpoint:** `GET /api/delivery_boy/customer_ratings/list`

**Description:** Get all ratings for a specific customer. This is a public endpoint (no authentication required).

**Query Parameters:**
- `user_id` (required): Customer/User ID
- `limit` (optional): Number of records per page (default: 10)
- `offset` (optional): Number of records to skip (default: 0)
- `sort` (optional): Field to sort by (default: 'id')
- `order` (optional): Sort order - 'ASC' or 'DESC' (default: 'DESC')

**Example:**
```
GET /api/delivery_boy/customer_ratings/list?user_id=1&limit=20&offset=0&sort=created_at&order=DESC
```

**Success Response (200):**
```json
{
    "status": 1,
    "data": {
        "average_rating": 4.5,
        "total_ratings": 25,
        "one_star_rating": 2,
        "two_star_rating": 3,
        "three_star_rating": 5,
        "four_star_rating": 8,
        "five_star_rating": 7,
        "rating_list": [
            {
                "id": 1,
                "user_id": 1,
                "delivery_boy_id": 5,
                "order_id": 123,
                "rate": 5,
                "review": "Good customer",
                "status": 1,
                "created_at": "2025-01-30T10:30:00.000000Z",
                "updated_at": "2025-01-30T10:30:00.000000Z",
                "deliveryBoy": {
                    "id": 5,
                    "name": "Delivery Boy Name",
                    "mobile": "9876543210"
                },
                "order": {
                    "id": 123,
                    "orders_id": "ORD123",
                    "active_status": 6
                }
            }
        ]
    },
    "total": 25
}
```

**Response Fields:**
- `average_rating`: Average rating (rounded to 1 decimal)
- `total_ratings`: Total number of ratings
- `one_star_rating`: Count of 1-star ratings
- `two_star_rating`: Count of 2-star ratings
- `three_star_rating`: Count of 3-star ratings
- `four_star_rating`: Count of 4-star ratings
- `five_star_rating`: Count of 5-star ratings
- `rating_list`: Array of rating objects
- `total`: Total count for pagination

---

## Admin Panel Endpoint

### Get Customer Ratings (Admin)

**Endpoint:** `GET /api/customers/ratings`

**Description:** Admin can view all ratings for a specific customer.

**Authentication:** Required (Admin login)

**Query Parameters:**
- `user_id` (required): Customer/User ID
- `limit` (optional): Number of records per page (default: 50)
- `offset` (optional): Number of records to skip (default: 0)
- `sort` (optional): Field to sort by (default: 'id')
- `order` (optional): Sort order - 'ASC' or 'DESC' (default: 'DESC')

**Example:**
```
GET /api/customers/ratings?user_id=1&limit=50&offset=0
```

**Success Response (200):**
```json
{
    "status": 1,
    "data": {
        "average_rating": 4.5,
        "total_ratings": 25,
        "rating_list": [
            {
                "id": 1,
                "user_id": 1,
                "delivery_boy_id": 5,
                "order_id": 123,
                "rate": 5,
                "review": "Good customer",
                "status": 1,
                "deliveryBoy": {
                    "id": 5,
                    "name": "Delivery Boy Name",
                    "mobile": "9876543210"
                },
                "order": {
                    "id": 123,
                    "orders_id": "ORD123",
                    "active_status": 6
                },
                "user": {
                    "id": 1,
                    "name": "John Doe",
                    "mobile": "1234567890",
                    "email": "john@example.com",
                    "profile": "profile_url"
                }
            }
        ]
    },
    "total": 25
}
```

---

## Database Schema

### Table: `customer_ratings`

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| user_id | integer | Foreign key to users table |
| delivery_boy_id | integer | Foreign key to delivery_boys table |
| order_id | integer | Foreign key to orders table |
| rate | tinyint | Rating (1-5) |
| review | text | Review text (nullable) |
| status | tinyint | Status (1 = Active, 0 = Inactive) |
| created_at | timestamp | Created timestamp |
| updated_at | timestamp | Updated timestamp |

**Unique Constraint:** `(delivery_boy_id, user_id, order_id)` - Ensures one rating per order

**Indexes:**
- `user_id`
- `delivery_boy_id`
- `order_id`

### Table: `users` (Updated)

New columns added:
- `average_rating` (decimal 3,2): Average rating from all delivery boys
- `total_ratings` (integer): Total number of ratings received

---

## Order Status Reference

**Delivered Status:** `active_status = 6`

Order must be in "Delivered" status before rating can be submitted.

---

## Error Codes

| Status Code | Description |
|-------------|-------------|
| 200 | Success |
| 400 | Bad Request (Validation errors) |
| 401 | Unauthorized (Authentication required) |
| 404 | Not Found (Order/User not found) |
| 422 | Unprocessable Entity (Business rule violation) |
| 500 | Internal Server Error |

---

## Example Usage

### JavaScript/React Native Example

```javascript
// Save Customer Rating
const saveCustomerRating = async (userId, orderId, rate, review) => {
  try {
    const response = await fetch(`${API_BASE_URL}/delivery_boy/customer_ratings/save`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${authToken}`
      },
      body: JSON.stringify({
        user_id: userId,
        order_id: orderId,
        rate: rate,
        review: review
      })
    });
    
    const data = await response.json();
    if (data.status === 1) {
      console.log('Rating saved:', data.message);
      return data.data;
    } else {
      console.error('Error:', data.message);
      throw new Error(data.message);
    }
  } catch (error) {
    console.error('API Error:', error);
    throw error;
  }
};

// Get Customer Ratings
const getCustomerRatings = async (userId) => {
  try {
    const response = await fetch(
      `${API_BASE_URL}/delivery_boy/customer_ratings/list?user_id=${userId}`,
      {
        method: 'GET',
        headers: {
          'Authorization': `Bearer ${authToken}`
        }
      }
    );
    
    const data = await response.json();
    return data.data;
  } catch (error) {
    console.error('API Error:', error);
    throw error;
  }
};
```

### cURL Examples

**Save Rating:**
```bash
curl -X POST "https://your-domain.com/api/delivery_boy/customer_ratings/save" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "order_id": 123,
    "rate": 5,
    "review": "Excellent customer"
  }'
```

**Get Ratings:**
```bash
curl -X GET "https://your-domain.com/api/delivery_boy/customer_ratings/list?user_id=1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Important Notes

1. **One Rating Per Order:** Each order can only be rated once. If rating exists, it will be updated.

2. **Order Status Check:** Rating can only be submitted after order is delivered (status = 6).

3. **Assignment Verification:** Only the delivery boy assigned to the order can rate the customer.

4. **Auto-Update:** Customer's average rating and total ratings count are automatically updated when a rating is saved/updated.

5. **Status Filter:** Only active ratings (status = 1) are included in list responses.

6. **Pagination:** Use `limit` and `offset` parameters for pagination in list endpoints.

---

## Support

For any issues or questions, please contact the development team.

**Last Updated:** January 30, 2025
