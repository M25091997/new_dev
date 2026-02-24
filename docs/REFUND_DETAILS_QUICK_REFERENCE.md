# Refund Details API - Quick Reference Guide

## Quick Endpoints Summary

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/refund_details` | GET | Get stored bank details & UPI ID |
| `/refund_details/bank/save` | POST | Save/Update bank account details |
| `/refund_details/bank/delete` | POST | Delete bank account details |
| `/refund_details/upi/save` | POST | Save/Update UPI ID |
| `/refund_details/upi/delete` | POST | Delete UPI ID |

---

## Save Bank Details

```javascript
POST /refund_details/bank/save
Headers: { Authorization: "Bearer {token}" }
Body: {
  "account_holder_name": "John Doe",
  "account_number": "1234567890",
  "ifsc_code": "SBIN0001234",
  "bank_name": "State Bank of India"
}
```

---

## Save UPI ID

```javascript
POST /refund_details/upi/save
Headers: { Authorization: "Bearer {token}" }
Body: {
  "upi_id": "john@paytm"
}
```

---

## Get Stored Details

```javascript
GET /refund_details
Headers: { Authorization: "Bearer {token}" }

Response: {
  "bank_details": { ... },
  "upi_id": "john@paytm"
}
```

---

## Return Request - Using Stored Details

### Option 1: Use Stored Details (Recommended)
```javascript
POST /submit_return_request
Body: {
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "...",
  "refund_method": "bank_transfer"
  // bank_details NOT required - uses stored details automatically
}
```

### Option 2: Override Stored Details
```javascript
POST /submit_return_request
Body: {
  "order_item_id": 123,
  "reason": "Product damaged",
  "video": "...",
  "refund_method": "bank_transfer",
  "bank_details": "{\"account_holder_name\":\"...\",...}" // Overrides stored
}
```

---

## Check Return Eligibility - Get Stored Details

```javascript
POST /check_return_eligibility
Body: { "order_item_id": 123 }

Response: {
  "can_return": true,
  "stored_refund_details": {
    "bank_details": { ... },
    "upi_id": "john@paytm"
  }
}
```

**Use this to pre-populate the return request form!**

---

## Frontend Flow

```
1. User opens return request form
   ↓
2. Call check_return_eligibility API
   ↓
3. Get stored_refund_details from response (you will get bank details and upi id)
   ↓
4. Pre-populate form fields with stored details
   ↓
5. User can edit if needed
   ↓
6. Submit return request (bank_details/upi_id optional)
```

---

## Important Notes

✅ **Bank details and UPI ID are OPTIONAL** in return request if saved in account  
✅ Stored details are **automatically used** if not provided  
✅ User can **override** stored details by providing them in request  
✅ Both bank details and UPI ID can be saved **simultaneously**  
✅ IFSC code is **automatically converted to uppercase**

---
