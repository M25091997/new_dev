# Refund Bank Account & UPI ID Management API Documentation

## Overview
This API allows customers to save and manage their bank account details and UPI ID for refunds. Once saved, these details can be automatically used when submitting return requests, eliminating the need to enter bank details every time.

## Base URL
All endpoints are under the customer API routes with authentication required.

**Authentication:** Bearer Token (api-customers guard)

---

## Endpoints

### 1. Get Refund Details
Get the user's stored bank account details and UPI ID.

**Endpoint:** `GET /refund_details`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Response:**
```json
{
  "status": true,
  "message": "Refund details retrieved successfully.",
  "data": {
    "bank_details": {
      "account_holder_name": "John Doe",
      "account_number": "1234567890",
      "ifsc_code": "SBIN0001234",
      "bank_name": "State Bank of India"
    },
    "upi_id": "john@paytm"
  }
}
```

**Response (when no details saved):**
```json
{
  "status": true,
  "message": "Refund details retrieved successfully.",
  "data": {
    "bank_details": null,
    "upi_id": null
  }
}
```

---

### 2. Save Bank Account Details
Add or update bank account details for refunds.

**Endpoint:** `POST /refund_details/bank/save`

**Headers:**
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Request Body:**
```json
{
  "account_holder_name": "John Doe",
  "account_number": "1234567890",
  "ifsc_code": "SBIN0001234",
  "bank_name": "State Bank of India"
}
```

**Validation Rules:**
- `account_holder_name`: Required, string, max 100 characters
- `account_number`: Required, string, max 50 characters
- `ifsc_code`: Required, string, max 20 characters, format: ABCD0123456 (4 letters, 0, 6 alphanumeric)
- `bank_name`: Required, string, max 100 characters

**Success Response:**
```json
{
  "status": true,
  "message": "Bank account details saved successfully.",
  "data": {
    "bank_details": {
      "account_holder_name": "John Doe",
      "account_number": "1234567890",
      "ifsc_code": "SBIN0001234",
      "bank_name": "State Bank of India"
    }
  }
}
```

**Error Response:**
```json
{
  "status": false,
  "message": "IFSC code is required."
}
```

---

### 3. Delete Bank Account Details
Remove saved bank account details.

**Endpoint:** `POST /refund_details/bank/delete`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response:**
```json
{
  "status": true,
  "message": "Bank account details deleted successfully."
}
```

---

### 4. Save UPI ID
Add or update UPI ID for refunds.

**Endpoint:** `POST /refund_details/upi/save`

**Headers:**
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Request Body:**
```json
{
  "upi_id": "john@paytm"
}
```

**Validation Rules:**
- `upi_id`: Required, string, max 100 characters, format: `example@paytm` or `example@ybl` etc.

**Success Response:**
```json
{
  "status": true,
  "message": "UPI ID saved successfully.",
  "data": {
    "upi_id": "john@paytm"
  }
}
```

**Error Response:**
```json
{
  "status": false,
  "message": "Invalid UPI ID format. Format: example@paytm"
}
```

---

### 5. Delete UPI ID
Remove saved UPI ID.

**Endpoint:** `POST /refund_details/upi/delete`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response:**
```json
{
  "status": true,
  "message": "UPI ID deleted successfully."
}
```

---

## Return Request Integration

### Check Return Eligibility
When checking return eligibility, the API now returns stored refund details that can be used to pre-populate the form.

**Endpoint:** `POST /check_return_eligibility`

**Request Body:**
```json
{
  "order_item_id": 123
}
```

**Response:**
```json
{
  "status": true,
  "message": "Product return eligibility checked.",
  "data": {
    "can_return": true,
    "return_status": 1,
    "return_days": 7,
    "order_days": 2,
    "remaining_days": 5,
    "message": "Product is eligible for return. You have 5 day(s) remaining to return.",
    "reason": "eligible",
    "stored_refund_details": {
      "bank_details": {
        "account_holder_name": "John Doe",
        "account_number": "1234567890",
        "ifsc_code": "SBIN0001234",
        "bank_name": "State Bank of India"
      },
      "upi_id": "john@paytm"
    }
  }
}
```

**Frontend Implementation:**
```javascript
// After checking eligibility, pre-populate form with stored details
if (response.data.stored_refund_details.bank_details) {
  // Pre-fill bank details form
  setBankDetails(response.data.stored_refund_details.bank_details);
}
if (response.data.stored_refund_details.upi_id) {
  // Pre-fill UPI ID field
  setUpiId(response.data.stored_refund_details.upi_id);
}
```

---

### Submit Return Request
When submitting a return request, bank details and UPI ID are **optional** if the user has saved them in their account.

**Endpoint:** `POST /submit_return_request`

**Request Body (with bank details in request):**
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video_or_file",
  "refund_method": "bank_transfer",
  "bank_details": "{\"account_holder_name\":\"John Doe\",\"account_number\":\"1234567890\",\"ifsc_code\":\"SBIN0001234\",\"bank_name\":\"State Bank of India\"}"
}
```

**Request Body (using stored bank details - bank_details not required):**
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video_or_file",
  "refund_method": "bank_transfer"
}
```

**Request Body (with UPI ID in request):**
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video_or_file",
  "refund_method": "upi",
  "upi_id": "john@paytm"
}
```

**Request Body (using stored UPI ID - upi_id not required):**
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video_or_file",
  "refund_method": "upi"
}
```

**Important Notes:**
1. If `bank_details` is not provided in the request, the system will automatically use the user's stored bank details (if available).
2. If `upi_id` is not provided in the request, the system will automatically use the user's stored UPI ID (if available).
3. If neither stored details nor request details are available, the API will return an error asking the user to provide bank details or save them in their account.

**Error Response (when no bank details available):**
```json
{
  "status": false,
  "message": "Bank details are required for bank transfer. Please provide bank details or save them in your account."
}
```

**Error Response (when no UPI ID available):**
```json
{
  "status": false,
  "message": "UPI ID is required for UPI refund. Please provide UPI ID or save it in your account."
}
```

---

## Frontend Implementation Flow

### Recommended User Flow:

1. **Save Refund Details (One-time setup):**
   ```
   User Profile/Settings → Refund Details Section
   → Save Bank Account or UPI ID
   ```

2. **Return Request Flow:**
   ```
   Order Details → Check Return Eligibility
   → Get stored_refund_details from response
   → Pre-populate form fields
   → User can edit if needed
   → Submit Return Request (bank_details/upi_id optional)
   ```

### Example React/Vue Implementation:

```javascript
// 1. Check return eligibility
const checkEligibility = async (orderItemId) => {
  const response = await api.post('/check_return_eligibility', {
    order_item_id: orderItemId
  });
  
  if (response.data.data.can_return) {
    // Pre-populate form with stored details
    const storedDetails = response.data.data.stored_refund_details;
    
    if (storedDetails.bank_details) {
      setFormData({
        ...formData,
        refund_method: 'bank_transfer',
        bank_details: storedDetails.bank_details
      });
    } else if (storedDetails.upi_id) {
      setFormData({
        ...formData,
        refund_method: 'upi',
        upi_id: storedDetails.upi_id
      });
    }
  }
  
  return response.data;
};

// 2. Submit return request (bank_details/upi_id optional if stored)
const submitReturnRequest = async (formData) => {
  const payload = {
    order_item_id: formData.order_item_id,
    reason: formData.reason,
    video: formData.video,
    refund_method: formData.refund_method
  };
  
  // Only include bank_details/upi_id if user wants to override stored details
  if (formData.bank_details && formData.refund_method === 'bank_transfer') {
    payload.bank_details = JSON.stringify(formData.bank_details);
  }
  
  if (formData.upi_id && formData.refund_method === 'upi') {
    payload.upi_id = formData.upi_id;
  }
  
  const response = await api.post('/submit_return_request', payload);
  return response.data;
};
```

---

## Error Codes & Messages

| Error Message | Description | Solution |
|--------------|-------------|----------|
| "Unauthorized access." | User not authenticated | Ensure valid Bearer token is sent |
| "Account holder name is required." | Missing account holder name | Provide account_holder_name in request |
| "Invalid IFSC code format. Format: ABCD0123456" | Invalid IFSC code | Use correct IFSC format (4 letters, 0, 6 alphanumeric) |
| "Invalid UPI ID format. Format: example@paytm" | Invalid UPI ID | Use correct UPI format (example@paytm, example@ybl, etc.) |
| "Bank details are required for bank transfer. Please provide bank details or save them in your account." | No bank details available | Either provide bank_details in request or save them first |
| "UPI ID is required for UPI refund. Please provide UPI ID or save it in your account." | No UPI ID available | Either provide upi_id in request or save it first |

---

## Testing

### Test Cases:

1. **Save Bank Details:**
   ```bash
   POST /refund_details/bank/save
   {
     "account_holder_name": "Test User",
     "account_number": "1234567890",
     "ifsc_code": "SBIN0001234",
     "bank_name": "State Bank of India"
   }
   ```

2. **Save UPI ID:**
   ```bash
   POST /refund_details/upi/save
   {
     "upi_id": "test@paytm"
   }
   ```

3. **Get Stored Details:**
   ```bash
   GET /refund_details
   ```

4. **Submit Return Request (without providing bank_details/upi_id):**
   ```bash
   POST /submit_return_request
   {
     "order_item_id": 123,
     "reason": "Test return",
     "video": "base64_video",
     "refund_method": "bank_transfer"
   }
   ```
   Should automatically use stored bank details.

---

## Notes

- All endpoints require authentication with `api-customers` guard
- Bank details are stored as JSON string in the database
- IFSC code is automatically converted to uppercase
- Users can have both bank details and UPI ID saved simultaneously
- Stored details can be overridden by providing them in the return request
- If stored details exist, they are automatically used when not provided in the request

---

## Support

For any issues or questions, please contact the backend development team.
