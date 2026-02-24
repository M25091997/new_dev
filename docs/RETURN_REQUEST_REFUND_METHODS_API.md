# Return Request Refund Methods API Documentation

## Overview
This API documentation describes the refund method options available when customers submit return requests. Customers can choose how they want to receive their refund based on their original payment method.

## Base URL
```
/api/customer
```

## Authentication
All endpoints require authentication using Bearer token in the Authorization header:
```
Authorization: Bearer {token}
```

---

## Refund Method Options

When submitting a return request, customers must select one of three refund methods:

### 1. Same as Payment Method (`same_as_payment`)
- **Available for:** Razorpay and Wallet payments only
- **Description:** Refund will be processed through the same payment method used for the original order
- **Requirements:** None (automatically uses original payment method)

### 2. Bank Transfer (`bank_transfer`)
- **Available for:** All payment methods (COD, Razorpay, Wallet, etc.)
- **Description:** Refund will be transferred directly to customer's bank account
- **Requirements:** Bank details must be provided (JSON format)

### 3. UPI (`upi`)
- **Available for:** All payment methods (COD, Razorpay, Wallet, etc.)
- **Description:** Refund will be sent to customer's UPI ID
- **Requirements:** Valid UPI ID must be provided

---

## Submit Return Request with Refund Method

### Endpoint
`POST /api/customer/submit_return_request`

### Request Body

#### Basic Fields (Required)
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video_or_file_upload",
  "refund_method": "bank_transfer"
}
```

#### Option 1: Same as Payment Method
```json
{
  "order_item_id": 123,
  "reason": "Product not as described",
  "video": "base64_encoded_video",
  "refund_method": "same_as_payment"
}
```
**Note:** Only available if original payment was via Razorpay or Wallet.

#### Option 2: Bank Transfer
```json
{
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "base64_encoded_video",
  "refund_method": "bank_transfer",
  "bank_details": "{\"account_holder_name\":\"John Doe\",\"account_number\":\"1234567890\",\"ifsc_code\":\"SBIN0001234\",\"bank_name\":\"State Bank of India\"}"
}
```

**Bank Details JSON Structure:**
```json
{
  "account_holder_name": "John Doe",
  "account_number": "1234567890",
  "ifsc_code": "SBIN0001234",
  "bank_name": "State Bank of India"
}
```

**Required Fields in bank_details:**
- `account_holder_name` (string) - Name as per bank account
- `account_number` (string) - Bank account number
- `ifsc_code` (string) - IFSC code of the bank branch
- `bank_name` (string) - Name of the bank

#### Option 3: UPI
```json
{
  "order_item_id": 123,
  "reason": "Wrong product received",
  "video": "base64_encoded_video",
  "refund_method": "upi",
  "upi_id": "john.doe@paytm"
}
```

**UPI ID Format:**
- Must match pattern: `username@provider`
- Examples: `john.doe@paytm`, `user123@phonepe`, `customer@ybl`
- Valid characters: alphanumeric, dots (.), underscores (_), hyphens (-)

### Response

**Success Response:**
```json
{
  "status": 1,
  "message": "Return request submitted successfully.",
  "data": {
    "return_request_id": 45,
    "order_item_id": 123,
    "request_status": "processing",
    "video_url": "https://example.com/storage/return_product/123/return_video_1234567890.mp4",
    "video_size": "2.5 MB"
  }
}
```

**Error Responses:**

1. **Invalid Refund Method:**
```json
{
  "status": 0,
  "message": "Same as payment method is only available for Razorpay and Wallet payments. Please select Bank Transfer or UPI."
}
```

2. **Missing Bank Details:**
```json
{
  "status": 0,
  "message": "Bank details are required for bank transfer."
}
```

3. **Invalid Bank Details Format:**
```json
{
  "status": 0,
  "message": "Invalid bank details format. Please provide valid JSON."
}
```

4. **Missing Required Bank Field:**
```json
{
  "status": 0,
  "message": "Account holder name is required in bank details."
}
```

5. **Missing UPI ID:**
```json
{
  "status": 0,
  "message": "UPI ID is required for UPI refund."
}
```

6. **Invalid UPI Format:**
```json
{
  "status": 0,
  "message": "Invalid UPI ID format. Format: example@paytm"
}
```

---

## Validation Rules

### Refund Method Availability

| Original Payment Method | Same as Payment | Bank Transfer | UPI |
|------------------------|-----------------|---------------|-----|
| Razorpay              | ✅ Yes          | ✅ Yes        | ✅ Yes |
| Wallet                | ✅ Yes          | ✅ Yes        | ✅ Yes |
| COD (Cash on Delivery) | ❌ No          | ✅ Yes        | ✅ Yes |
| Other Methods         | ❌ No          | ✅ Yes        | ✅ Yes |

### Field Validation

1. **refund_method:**
   - Required: Yes
   - Type: String
   - Values: `same_as_payment`, `bank_transfer`, `upi`

2. **bank_details:**
   - Required: Yes (if refund_method = `bank_transfer`)
   - Type: JSON String
   - Format: Valid JSON with required fields
   - Required Fields: `account_holder_name`, `account_number`, `ifsc_code`, `bank_name`

3. **upi_id:**
   - Required: Yes (if refund_method = `upi`)
   - Type: String
   - Max Length: 100 characters
   - Pattern: `^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$`
   - Examples: `john.doe@paytm`, `user123@phonepe`, `customer@ybl`

---

## Example Requests

### Example 1: Razorpay Order - Same as Payment
```bash
curl -X POST https://your-domain.com/api/customer/submit_return_request \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "order_item_id": 123,
    "reason": "Product damaged during delivery",
    "video": "base64_encoded_video_data",
    "refund_method": "same_as_payment"
  }'
```

### Example 2: COD Order - Bank Transfer
```bash
curl -X POST https://your-domain.com/api/customer/submit_return_request \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "order_item_id": 456,
    "reason": "Wrong size received",
    "video": "base64_encoded_video_data",
    "refund_method": "bank_transfer",
    "bank_details": "{\"account_holder_name\":\"Jane Smith\",\"account_number\":\"9876543210\",\"ifsc_code\":\"HDFC0001234\",\"bank_name\":\"HDFC Bank\"}"
  }'
```

### Example 3: Wallet Order - UPI
```bash
curl -X POST https://your-domain.com/api/customer/submit_return_request \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "order_item_id": 789,
    "reason": "Product not as described",
    "video": "base64_encoded_video_data",
    "refund_method": "upi",
    "upi_id": "jane.smith@paytm"
  }'
```

### Example 4: File Upload (Alternative to Base64)
```bash
curl -X POST https://your-domain.com/api/customer/submit_return_request \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: multipart/form-data" \
  -F "order_item_id=123" \
  -F "reason=Product damaged" \
  -F "video=@/path/to/video.mp4" \
  -F "refund_method=bank_transfer" \
  -F "bank_details={\"account_holder_name\":\"John Doe\",\"account_number\":\"1234567890\",\"ifsc_code\":\"SBIN0001234\",\"bank_name\":\"State Bank of India\"}"
```

---

## Admin Panel Integration

### Viewing Refund Details

In the admin panel (`/return-requests`), refund information is displayed:

1. **List View:**
   - **Refund Method Column:** Shows the selected refund method with a badge
     - Blue badge: "Same as Payment"
     - Info badge: "Bank Transfer"
     - Green badge: "UPI"
   - For UPI method, UPI ID is displayed below the badge

2. **Details Modal:**
   - **Refund Information Section** includes:
     - Refund method badge
     - **Bank Details** (if bank_transfer):
       - Account Holder Name
       - Account Number
       - IFSC Code
       - Bank Name
     - **UPI Details** (if upi):
       - UPI ID

### API Response Structure

When fetching return requests via admin API (`GET /api/return_requests`), the response includes:

```json
{
  "status": 1,
  "data": [
    {
      "id": 45,
      "order_id": 123,
      "refund_method": "bank_transfer",
      "bank_details": {
        "account_holder_name": "John Doe",
        "account_number": "1234567890",
        "ifsc_code": "SBIN0001234",
        "bank_name": "State Bank of India"
      },
      "upi_id": null,
      // ... other fields
    }
  ]
}
```

---

## Refund Processing Flow

1. **Customer Submits Return Request:**
   - Selects refund method
   - Provides required details (bank_details or upi_id)
   - Uploads product video
   - Submits request

2. **Admin Reviews Request:**
   - Views refund method and details in admin panel
   - Approves or rejects return request
   - Assigns delivery boy for pickup

3. **Product Pickup:**
   - Delivery boy picks up product from customer
   - Updates return request status

4. **Refund Processing:**
   - Admin processes refund based on selected method:
     - **Same as Payment:** Automatic refund via original payment gateway
     - **Bank Transfer:** Manual transfer to provided bank account
     - **UPI:** Transfer to provided UPI ID

5. **Completion:**
   - Return request marked as completed
   - Customer receives refund confirmation

---

## Error Handling

### Common Errors

1. **"Please select a refund method."**
   - Solution: Include `refund_method` in request body

2. **"Invalid refund method selected."**
   - Solution: Use one of: `same_as_payment`, `bank_transfer`, `upi`

3. **"Same as payment method is only available for Razorpay and Wallet payments."**
   - Solution: For COD or other payment methods, use `bank_transfer` or `upi`

4. **"Bank details are required for bank transfer."**
   - Solution: Provide `bank_details` as JSON string with all required fields

5. **"Invalid bank details format. Please provide valid JSON."**
   - Solution: Ensure `bank_details` is valid JSON string

6. **"UPI ID is required for UPI refund."**
   - Solution: Provide `upi_id` field

7. **"Invalid UPI ID format. Format: example@paytm"**
   - Solution: Use correct UPI format: `username@provider`

---

## Best Practices

1. **Validate Payment Method First:**
   - Check original payment method before showing refund options
   - Only show "Same as Payment" for Razorpay/Wallet orders

2. **Bank Details Validation:**
   - Validate IFSC code format (11 characters: 4 letters + 0 + 6 digits)
   - Verify account number format
   - Ensure account holder name matches bank records

3. **UPI ID Validation:**
   - Validate UPI format on client side before submission
   - Show examples: `username@paytm`, `user@phonepe`

4. **Security:**
   - Never log sensitive bank details
   - Encrypt bank details in database
   - Use HTTPS for all API calls

5. **User Experience:**
   - Show clear instructions for each refund method
   - Display examples of valid formats
   - Provide helpful error messages

---

## Database Schema

### Return Requests Table

```sql
ALTER TABLE return_requests ADD COLUMN refund_method VARCHAR(255) NULL AFTER remarks;
ALTER TABLE return_requests ADD COLUMN bank_details TEXT NULL AFTER refund_method;
ALTER TABLE return_requests ADD COLUMN upi_id VARCHAR(100) NULL AFTER bank_details;
```

### Field Descriptions

- **refund_method:** Stores selected refund method (`same_as_payment`, `bank_transfer`, `upi`)
- **bank_details:** JSON string containing bank account details
- **upi_id:** UPI identifier for refund

---

## Support

For issues or questions regarding refund methods:
- Contact the development team
- Check API logs for detailed error messages
- Verify payment method before selecting refund option

---

## Changelog

### Version 1.0.0 (2025-01-20)
- Initial implementation of refund method options
- Support for same_as_payment, bank_transfer, and upi
- Admin panel integration
- Comprehensive validation and error handling

