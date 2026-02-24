# Meilisearch Product Search & Suggestions API Documentation

This document provides API specifications for the Product Search and Suggestions APIs that use Meilisearch for fast, typo-tolerant search with geo-location support.

---

## Search API

### Endpoint
```
POST /customer/products/search
```

### Request Payload

```json
{
  "search": "laptop",
  "limit": 20,
  "offset": 0,
  "sort": "min_price",
  "order": "ASC",
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 10
}
```

### Request Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| `search` | string | Yes | - | Search query (product name, description, etc.) |
| `limit` | integer | No | 10 | Number of results per page |
| `offset` | integer | No | 0 | Pagination offset |
| `sort` | string | No | "id" | Field to sort by (id, name, created_at, min_price, min_discounted_price) |
| `order` | string | No | "DESC" | Sort order (ASC or DESC) |
| `latitude` | float | No | - | User's latitude for geo-location search |
| `longitude` | float | No | - | User's longitude for geo-location search |
| `radius` | integer | No | - | Search radius in kilometers (when lat/lng provided) |

### Response

```json
{
  "error": false,
  "total": 150,
  "data": {
    "hits": [
      {
        "id": 123,
        "name": "Laptop XYZ",
        "slug": "laptop-xyz",
        "description": "High-performance laptop with latest processor...",
        "image_url": "https://admin.bringmart.in/storage/products/1754549182_9523.webp",
        "manufacturer": "Tech Corp",
        "seller_id": 1,
        "seller_name": "Tech Store",
        "seller_status": 1,
        "category_id": 3,
        "category_name": "Electronics",
        "brand_id": 1,
        "brand_name": "Brand Name",
        "is_approved": 1,
        "status": 1,
        "min_price": 499.00,
        "max_price": 599.00,
        "min_discounted_price": 499.00,
        "has_variants": true,
        "tax_id": 1,
        "tax_title": "GST",
        "tax_percentage": "18",
        "fssai_lic_no": "10100101010101",
        "seller_fssai_lic_no": "20200202020202",
        "seller_store_name": "Tech Store",
        "_geo": {
          "lat": 22.8046,
          "lng": 86.2029
        }
      }
    ],
    "total": 150,
    "offset": 0,
    "limit": 20
  }
}
```

### Response Fields

- **error**: Boolean indicating if request was successful
- **total**: Total number of matching products
- **data**: Object containing Meilisearch search results
  - **hits**: Array of product documents from Meilisearch
  - **total**: Total number of matching products
  - **offset**: Current pagination offset
  - **limit**: Number of results per page

Each product document includes:
- Basic info (id, name, slug, description, image_url, manufacturer)
- Seller information (seller_id, seller_name, seller_status, seller_store_name)
- Category and brand details (category_id, category_name, brand_id, brand_name)
- Pricing (min_price, max_price, min_discounted_price)
- Tax information (tax_id, tax_title, tax_percentage)
- FSSAI license numbers (fssai_lic_no, seller_fssai_lic_no)
- Geo-location (_geo object with lat/lng if available)
- Product flags (is_approved, status, has_variants)

**Note:** This API returns Meilisearch results directly. For full product details with variants and images, use the regular search endpoint or fetch product details separately.

---

## Suggestions API

### Endpoint
```
POST /customer/products/suggestions
```

### Request Payload

```json
{
  "search": "lap",
  "limit": 10,
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 10
}
```

### Request Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| `search` | string | Yes | - | Search query (minimum 1 character) |
| `limit` | integer | No | 10 | Number of suggestions to return |
| `latitude` | float | No | - | User's latitude for geo-location filtering |
| `longitude` | float | No | - | User's longitude for geo-location filtering |
| `radius` | integer | No | - | Search radius in kilometers (when lat/lng provided) |

### Response

```json
{
  "error": false,
  "data": [
    {
      "id": 123,
      "name": "Laptop XYZ",
      "slug": "laptop-xyz",
      "image_url": "https://admin.bringmart.in/storage/products/1754549182_9523.webp",
      "price": 499.00,
      "category_name": "Electronics",
      "seller_store_name": "Tech Store"
    },
    {
      "id": 124,
      "name": "Laptop Stand",
      "slug": "laptop-stand",
      "image_url": "https://admin.bringmart.in/storage/products/image2.jpg",
      "price": 29.99,
      "category_name": "Accessories",
      "seller_store_name": "Tech Store"
    }
  ],
  "total": 2
}
```

### Response Fields

- **error**: Boolean indicating if request was successful
- **data**: Array of suggestion objects with minimal fields
- **total**: Number of suggestions returned

Each suggestion includes:
- **id**: Product ID
- **name**: Product name
- **slug**: Product slug
- **image_url**: Full URL to product image
- **price**: Minimum discounted price (or regular price if no discount)
- **category_name**: Product category name
- **seller_store_name**: Store name of the seller

---

## Example Requests

### Example 1: Basic Search

**Request:**
```json
{
  "search": "laptop",
  "limit": 10,
  "offset": 0
}
```

**Response:**
```json
{
  "error": false,
  "total": 25,
  "data": {
    "hits": [...],
    "total": 25,
    "offset": 0,
    "limit": 10
  }
}
```

### Example 2: Search with Geo-Location

**Request:**
```json
{
  "search": "laptop",
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 10,
  "limit": 20
}
```

**Response:**
Returns products within 10km of the specified location. Results are first ranked by relevance, then sorted by price.

### Example 3: Search with Sorting

**Request:**
```json
{
  "search": "laptop",
  "sort": "min_price",
  "order": "ASC",
  "limit": 20
}
```

**Response:**
Returns products sorted by price (lowest first). Results are first ranked by relevance (name matches rank highest), then sorted by price within each relevance group.

### Example 4: Get Suggestions

**Request:**
```json
{
  "search": "lap",
  "limit": 5
}
```

**Response:**
```json
{
  "error": false,
  "data": [
    {
      "id": 123,
      "name": "Laptop XYZ",
      "slug": "laptop-xyz",
      "image_url": "https://admin.bringmart.in/storage/products/image.jpg",
      "price": 499.00,
      "category_name": "Electronics",
      "seller_store_name": "Tech Store"
    }
  ],
  "total": 1
}
```

### Example 5: Suggestions with Geo-Location

**Request:**
```json
{
  "search": "lap",
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 5,
  "limit": 10
}
```

**Response:**
Returns suggestions for products within 5km of the specified location.

---

## Error Responses

### Validation Error

**Request:**
```json
{
  "search": ""
}
```

**Response:**
```json
{
  "error": true,
  "message": "The search field is required."
}
```

### No Products Found

**Request:**
```json
{
  "search": "nonexistentproductxyz123"
}
```

**Response:**
```json
{
  "error": false,
  "total": 0,
  "data": {
    "hits": [],
    "total": 0,
    "offset": 0,
    "limit": 20
  }
}
```

**Note:** The API returns an empty hits array with total: 0, not an error. This allows the client to handle empty results gracefully.

### Empty Suggestions

**Request:**
```json
{
  "search": "xyz123nonexistent"
}
```

**Response:**
```json
{
  "error": false,
  "data": [],
  "total": 0
}
```

---

## Notes

- **Meilisearch Only**: These APIs use Meilisearch exclusively. If Meilisearch is disabled, the APIs will return an error (503 status code) instead of falling back to database search.
- **Response Format**: The search API returns Meilisearch results directly in the `hits` array. Each hit contains indexed product data from Meilisearch.
- **Geo-location Search**: Requires both `latitude` and `longitude` parameters. If geo-location filtering fails (e.g., `_geo` field not properly configured), the search will automatically retry without geo filtering.
- **Typo Tolerance**: Search is typo-tolerant thanks to Meilisearch's built-in typo handling.
- **Automatic Filtering**: Results are automatically filtered to show only approved, active products from active sellers.
- **Relevance Ranking**: Results are ranked by relevance first (name matches rank highest), then sorted by the specified field (e.g., price).
- **Pricing**: All prices are in the base currency configured in the system. Prices shown are minimum/maximum from product variants.
- **Image URLs**: Image URLs are full absolute URLs ready to use.
- **Radius**: The `radius` parameter is in kilometers (e.g., 10 = 10km). It's converted to meters internally for Meilisearch.
- **Sorting**: When sorting is applied, Meilisearch first ranks by relevance, then applies the sort. This ensures relevant results appear first even when sorted by price.

---

## Authentication

Both APIs may require authentication depending on your application configuration. If authentication is required, include the authentication token in the request headers:

```
Authorization: Bearer {token}
```

---

## Support

For issues or questions:
1. Check that Meilisearch is properly configured and indexed
2. Verify environment variables are set correctly (`MEILISEARCH_ENABLED`, `MEILISEARCH_HOST`, `MEILISEARCH_KEY`)
3. Check Laravel logs: `storage/logs/laravel.log`
4. Ensure products are indexed: `php artisan meilisearch:index-products`
