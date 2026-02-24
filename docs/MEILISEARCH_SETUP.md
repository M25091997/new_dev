# Meilisearch Setup Guide

This document explains how to set up and use Meilisearch for product search in the application.

## Installation

Meilisearch PHP SDK has been installed via Composer. You need to install and run Meilisearch server separately.

### Install Meilisearch Server

#### Using Docker (Recommended)
```bash
docker run -d \
  --name meilisearch \
  -p 7700:7700 \
  -v $(pwd)/meili_data:/meili_data \
  getmeili/meilisearch:latest
```

#### Using Homebrew (macOS)
```bash
brew install meilisearch
meilisearch
```

#### Using APT (Ubuntu/Debian)
```bash
curl -L https://install.meilisearch.com | sh
./meilisearch
```

For more installation options, visit: https://www.meilisearch.com/docs/learn/getting_started/installation

## Configuration

Add the following environment variables to your `.env` file:

```env
# Meilisearch Configuration
MEILISEARCH_ENABLED=true
MEILISEARCH_HOST=http://127.0.0.1:7700
MEILISEARCH_KEY=your_master_key_here
MEILISEARCH_INDEX_NAME=products
```

### Environment Variables

- `MEILISEARCH_ENABLED`: Set to `true` to enable Meilisearch, `false` to use database search (default: `false`)
- `MEILISEARCH_HOST`: Meilisearch server URL (default: `http://127.0.0.1:7700`)
- `MEILISEARCH_KEY`: Master key for Meilisearch (optional, required for production)
- `MEILISEARCH_INDEX_NAME`: Name of the index to use (default: `products`)

## Database Setup

**No database migration required!** The system uses the seller's location directly from the `sellers` table. Products inherit their geo-location from their associated seller during indexing.

## Indexing Products

### Initial Indexing

After setting up Meilisearch, you need to index all existing products:

```bash
php artisan meilisearch:index-products
```

This command will:
1. Load all approved and active products with their seller relationships
2. Index them to Meilisearch using seller's latitude/longitude for geo-location

### Automatic Indexing

Products are automatically indexed when:
- A new product is created (if approved and active)
- An existing product is updated
- A product is deleted (removed from index)

## API Endpoints

### Get Meilisearch Status
```
GET /api/meilisearch/status
```

Returns the current status, connection info, and index statistics.

### Index All Products
```
POST /api/meilisearch/index-products
```

Manually trigger indexing of all products.

### Index Single Product
```
POST /api/meilisearch/index-product
Body: { "product_id": 123 }
```

Index a specific product.

### Delete Product from Index
```
POST /api/meilisearch/delete-product
Body: { "product_id": 123 }
```

Remove a product from the Meilisearch index.

## Product Search API

The customer product search API (`POST /api/customer/products/search`) now supports:

### Basic Search
```json
{
  "search": "laptop",
  "limit": 20,
  "offset": 0
}
```

### Geo Location Search
```json
{
  "search": "laptop",
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 10000
}
```

- `latitude`: Customer's latitude
- `longitude`: Customer's longitude
- `radius`: Search radius in meters (optional)

When geo location is provided, products are sorted by distance from the customer's location.

## Features

1. **Full-text Search**: Search across product name, description, slug, manufacturer, seller name, category, and brand
2. **Geo Location Search**: Find products near a specific location
3. **Automatic Sync**: Products are automatically synced to Meilisearch on create/update/delete
4. **Fallback**: If Meilisearch is disabled or unavailable, the system falls back to database search
5. **Filtering**: Filter by seller, category, approval status, etc.

## Troubleshooting

### Meilisearch Not Connecting

1. Check if Meilisearch server is running:
   ```bash
   curl http://127.0.0.1:7700/health
   ```

2. Verify `MEILISEARCH_HOST` in `.env` matches your Meilisearch server URL

3. Check application logs for connection errors

### Products Not Appearing in Search

1. Ensure products are indexed:
   ```bash
   php artisan meilisearch:index-products
   ```

2. Check if products meet indexing criteria:
   - `is_approved = 1`
   - `status = 1`
   - Seller status is active

3. Verify Meilisearch index stats:
   ```
   GET /api/meilisearch/status
   ```

### Performance Issues

- Increase Meilisearch server resources (CPU, RAM)
- Adjust batch size in `MeilisearchService::indexProducts()` method
- Consider using a dedicated Meilisearch instance for production

## Disabling Meilisearch

To disable Meilisearch and use database search:

1. Set `MEILISEARCH_ENABLED=false` in `.env`
2. Restart your application

The search API will automatically fall back to database search.

