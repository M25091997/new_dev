# API – Store Opening Days & Time

Seller store opening days and opening/closing time. Base URL: `https://admindev.bringmart.in/api` (or your env).

---

## 1. Admin: Create seller

**POST** `/sellers/save`  
Content-Type: `multipart/form-data`  
Auth: required (admin)

**Form fields (new/optional):**

| Field | Type | Description |
|-------|------|-------------|
| store_opening_days | string | JSON array of day codes, e.g. `["mon","tue","wed","thu","fri","sat","sun"]` |
| store_opening_time | string | Opening time, e.g. `09:00` (HH:mm) |
| store_closing_time | string | Closing time, e.g. `18:00` (HH:mm) |

**Day codes:** `mon`, `tue`, `wed`, `thu`, `fri`, `sat`, `sun`

---

## 2. Admin: Update seller

**POST** `/sellers/update`  
Content-Type: `multipart/form-data`  
Auth: required (admin)

Same optional form fields:

| Field | Type | Description |
|-------|------|-------------|
| store_opening_days | string | JSON array e.g. `["mon","tue","wed","thu","fri","sat","sun"]` |
| store_opening_time | string | e.g. `09:00` |
| store_closing_time | string | e.g. `18:00` |

---

## 3. Seller self-registration

**POST** `/seller/register`  
Content-Type: `multipart/form-data`  
Auth: not required

**Optional form/body fields:**

| Field | Type | Description |
|-------|------|-------------|
| store_opening_days | string | JSON array e.g. `["mon","tue",...,"sun"]` |
| store_opening_time | string | e.g. `09:00` |
| store_closing_time | string | e.g. `18:00` |

---

## 4. Seller edit (get seller for edit)

**GET** `/sellers/edit/{id}`  
Auth: required (admin)

**Response** includes (when set):

```json
{
  "store_opening_days": ["mon", "tue", "wed", "thu", "fri"],
  "store_opening_time": "09:00:00",
  "store_closing_time": "18:00:00"
}
```

- `store_opening_days`: array of day codes, or `null`
- `store_opening_time` / `store_closing_time`: time string (HH:mm:ss) or `null`

---

*Last updated: Feb 2026*
