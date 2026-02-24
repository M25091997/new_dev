# App Banners API (Mobile)

Banners are managed in the admin panel and consumed by **Customer**, **Delivery Boy**, and **Seller** mobile apps.

---

## Public route (no auth)

Use this URL from mobile apps **without** any login token:

**Endpoint:** `GET /api/banners`

**URL:** `https://yoursite.com/api/banners?type=customer` (or `delivery_boy` / `seller`)

| Parameter | Required | Description |
|-----------|----------|-------------|
| `type` | Yes | One of: `customer`, `delivery_boy`, `seller` |
| `slug` | No | If provided, returns only the banner with this slug for the given type. |

**Examples:**

- All banners: `GET /api/banners?type=customer`
- Single banner: `GET /api/banners?type=customer&slug=home-offer`

**Response:** `{ "status": 1, "data": [ ... ] }` or single object when `slug` is used.

---

## Protected routes (admin, auth required)

Send header: `Authorization: Bearer <admin_access_token>`

- `GET /api/app_banners` – list all banners
- `GET /api/app_banners/check-slug?slug=...&type=...`
- `POST /api/app_banners/save`
- `POST /api/app_banners/update`
- `POST /api/app_banners/delete`

**Note:** Public banners API is **`/api/banners`** (no `app_`). Admin APIs use **`/api/app_banners`** (with auth).
