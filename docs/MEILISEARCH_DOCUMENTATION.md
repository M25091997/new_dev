# Meilisearch Integration Documentation

Complete guide for using Meilisearch product search with geo-location support in the application.

## Table of Contents

1. [Overview](#overview)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Database Setup](#database-setup)
5. [Indexing Products](#indexing-products)
6. [API Endpoints](#api-endpoints)
7. [Product Search API](#product-search-api)
8. [Command Reference](#command-reference)
9. [Troubleshooting](#troubleshooting)
10. [Best Practices](#best-practices)

---

## Overview

Meilisearch is integrated into the application to provide fast, typo-tolerant full-text search with geo-location support. Products are automatically indexed when created, updated, or deleted, and the system falls back to database search if Meilisearch is disabled.

### Key Features

- ✅ Full-text search across product name, description, slug, manufacturer, seller name, category, and brand
- ✅ Geo-location search using seller's latitude/longitude
- ✅ Automatic product synchronization on create/update/delete
- ✅ Fallback to database search when Meilisearch is disabled
- ✅ Filtering by seller, category, approval status, etc.
- ✅ Typo-tolerant search with ranking

---

## Installation

### Step 1: Install Meilisearch Server

#### Option A: Using Docker (Recommended)

```bash
docker run -d \
  --name meilisearch \
  -p 7700:7700 \
  -v $(pwd)/meili_data:/meili_data \
  getmeili/meilisearch:latest
```

#### Option B: Using Homebrew (macOS)

```bash
brew install meilisearch
meilisearch
```

#### Option C: Using APT (Ubuntu/Debian)

```bash
curl -L https://install.meilisearch.com | sh
./meilisearch
```

#### Option D: Using Binary

Download from [Meilisearch Releases](https://github.com/meilisearch/meilisearch/releases) and run:

```bash
./meilisearch
```

### Step 2: Install PHP SDK

The Meilisearch PHP SDK is already installed via Composer:

```bash
composer require meilisearch/meilisearch-php
```

---

## Configuration

### Environment Variables

Add the following to your `.env` file:

```env
# Meilisearch Configuration
MEILISEARCH_ENABLED=true
MEILISEARCH_HOST=http://127.0.0.1:7700
MEILISEARCH_KEY=your_master_key_here
MEILISEARCH_INDEX_NAME=products
```

### Configuration Parameters

| Variable | Description | Default | Required |
|----------|-------------|---------|----------|
| `MEILISEARCH_ENABLED` | Enable/disable Meilisearch | `false` | No |
| `MEILISEARCH_HOST` | Meilisearch server URL | `http://127.0.0.1:7700` | Yes |
| `MEILISEARCH_KEY` | Master key for authentication | (empty) | No (required for production) |
| `MEILISEARCH_INDEX_NAME` | Name of the index | `products` | No |

### Production Setup

For production, set a master key:

```bash
# Generate a secure key
openssl rand -hex 32

# Add to .env
MEILISEARCH_KEY=your_generated_key_here
```

Then start Meilisearch with the key:

```bash
meilisearch --master-key="your_generated_key_here"
```

---

## Database Setup

**No database migration required!** The system uses the seller's location directly from the `sellers` table. Products inherit their geo-location from their associated seller.

### How Geo-Location Works

- Products don't store latitude/longitude
- Location is retrieved from `sellers.latitude` and `sellers.longitude` during indexing
- If a seller doesn't have location data, the product is indexed without geo-location

---

## Indexing Products

### Initial Indexing

After setting up Meilisearch, index all existing products:

```bash
php artisan meilisearch:index-products
```

This will:
1. Load all approved and active products with active sellers
2. Index them to Meilisearch with seller's geo-location
3. Display total documents indexed

### Automatic Indexing

Products are automatically indexed when:
- ✅ A new product is created (if approved and active)
- ✅ An existing product is updated
- ✅ A product is deleted (removed from index)

**Note:** Only products with `is_approved = 1`, `status = 1`, and an active seller are indexed.

### Manual Indexing

#### Index All Products

```bash
php artisan meilisearch:index-products
```

#### Index Specific Product

```bash
php artisan meilisearch:index-products --product-id=123
```

#### Index with Custom Batch Size

```bash
php artisan meilisearch:index-products --batch-size=50
```

#### Force Index (Even if Disabled)

```bash
php artisan meilisearch:index-products --force
```

---

## API Endpoints

All Meilisearch management endpoints require admin authentication.

### Base URL
```
/api/meilisearch
```

### 1. Get Status

Get Meilisearch connection status and index statistics.

**Endpoint:** `GET /api/meilisearch/status`

**Response:**
```json
{
  "error": false,
  "data": {
    "enabled": true,
    "is_connected": true,
    "stats": {
      "numberOfDocuments": 1250,
      "isIndexing": false,
      "fieldDistribution": {
        "name": 1250,
        "description": 1250
      }
    },
    "config": {
      "host": "http://127.0.0.1:7700",
      "index_name": "products"
    }
  }
}
```

### 2. Index All Products

Manually trigger indexing of all products.

**Endpoint:** `POST /api/meilisearch/index-products`

**Response:**
```json
{
  "error": false,
  "data": {
    "success": true,
    "message": "Products indexed successfully",
    "stats": {
      "numberOfDocuments": 1250
    }
  }
}
```

### 3. Index Single Product

Index a specific product by ID.

**Endpoint:** `POST /api/meilisearch/index-product`

**Request Body:**
```json
{
  "product_id": 123
}
```

**Response:**
```json
{
  "error": false,
  "data": {
    "success": true,
    "message": "Product indexed successfully"
  }
}
```

### 4. Delete Product from Index

Remove a product from the Meilisearch index.

**Endpoint:** `POST /api/meilisearch/delete-product`

**Request Body:**
```json
{
  "product_id": 123
}
```

**Response:**
```json
{
  "error": false,
  "data": {
    "success": true,
    "message": "Product deleted from index successfully"
  }
}
```

---

## Product Search API

The customer product search API automatically uses Meilisearch when enabled.

### Endpoint

```
POST /api/customer/products/search
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `search` | string | Yes | Search query |
| `limit` | integer | No | Number of results (default: 10) |
| `offset` | integer | No | Pagination offset (default: 0) |
| `latitude` | float | No | Customer's latitude for geo search |
| `longitude` | float | No | Customer's longitude for geo search |
| `radius` | integer | No | Search radius in meters (default: unlimited) |
| `sort` | string | No | Sort field (default: 'id') |
| `order` | string | No | Sort order: 'ASC' or 'DESC' (default: 'DESC') |

### Example Requests

#### Basic Search

```json
{
  "search": "laptop",
  "limit": 20,
  "offset": 0
}
```

#### Geo-Location Search

```json
{
  "search": "laptop",
  "latitude": 22.8046,
  "longitude": 86.2029,
  "radius": 10000,
  "limit": 20
}
```

**Note:** When `latitude` and `longitude` are provided, products are sorted by distance from the customer's location.

#### Search with Sorting

```json
{
  "search": "mobile phone",
  "sort": "name",
  "order": "ASC",
  "limit": 50
}
```

### Response Format

```json
{
  "error": false,
  "data": {
    "total": 25,
    "data": [
      {
        "id": 123,
        "name": "Laptop XYZ",
        "description": "...",
        "seller_name": "Tech Store",
        "category_name": "Electronics",
        "variants": [...],
        "is_favorite": false,
        ...
      }
    ]
  }
}
```

### Fallback Behavior

If Meilisearch is disabled or unavailable, the API automatically falls back to database search using SQL LIKE queries.

---

## Command Reference

### `meilisearch:index-products`

Index products to Meilisearch.

**Signature:**
```bash
php artisan meilisearch:index-products [options]
```

**Options:**

| Option | Description | Default |
|--------|-------------|---------|
| `--force` | Force reindex even if Meilisearch is disabled | - |
| `--product-id=ID` | Index a specific product by ID | - |
| `--batch-size=SIZE` | Number of products per batch | 100 |

**Examples:**

```bash
# Index all products
php artisan meilisearch:index-products

# Index specific product
php artisan meilisearch:index-products --product-id=123

# Index with smaller batches
php artisan meilisearch:index-products --batch-size=50

# Force index (bypass enabled check)
php artisan meilisearch:index-products --force
```

**Output:**
```
Starting product indexing...
Indexing products to Meilisearch (batch size: 100, geo location is taken from seller relationship)...
Indexing completed successfully!
Total documents indexed: 1250
```

---

## Troubleshooting

### Meilisearch Not Connecting

**Problem:** Connection to Meilisearch server fails.

**Solutions:**
1. Verify Meilisearch is running:
   ```bash
   curl http://127.0.0.1:7700/health
   ```
   Should return: `{"status":"available"}`

2. Check `MEILISEARCH_HOST` in `.env` matches your server URL

3. Verify firewall/network allows connection to port 7700

4. Check application logs:
   ```bash
   tail -f storage/logs/laravel.log
   ```

### Products Not Appearing in Search

**Problem:** Products don't show up in search results.

**Solutions:**
1. Ensure products are indexed:
   ```bash
   php artisan meilisearch:index-products
   ```

2. Verify product meets indexing criteria:
   - `is_approved = 1`
   - `status = 1`
   - Seller status is active
   - Seller has latitude/longitude (for geo search)

3. Check index stats:
   ```bash
   curl http://127.0.0.1:7700/indexes/products/stats
   ```

4. Verify product exists in index:
   ```bash
   curl "http://127.0.0.1:7700/indexes/products/search?q=product_name"
   ```

### Indexing Fails

**Problem:** `meilisearch:index-products` command fails.

**Solutions:**
1. Check Meilisearch server logs
2. Verify database connection
3. Check product relationships (seller, category, brand) exist
4. Ensure sufficient memory for large batches
5. Try smaller batch size: `--batch-size=10`

### Geo-Location Search Not Working

**Problem:** Products not sorted by distance.

**Solutions:**
1. Verify sellers have latitude/longitude:
   ```sql
   SELECT id, name, latitude, longitude FROM sellers WHERE latitude IS NOT NULL;
   ```

2. Check product-seller relationship is loaded during indexing

3. Verify `_geo` field in Meilisearch document:
   ```bash
   curl "http://127.0.0.1:7700/indexes/products/documents/PRODUCT_ID"
   ```

4. Ensure `latitude` and `longitude` are provided in search request

### Performance Issues

**Problem:** Slow indexing or search.

**Solutions:**
1. Increase Meilisearch server resources (CPU, RAM)
2. Reduce batch size: `--batch-size=50`
3. Use dedicated Meilisearch instance for production
4. Monitor Meilisearch server metrics
5. Consider indexing during off-peak hours

### Disabling Meilisearch

To disable and use database search:

1. Set in `.env`:
   ```env
   MEILISEARCH_ENABLED=false
   ```

2. Restart application (if using queue workers, restart them too)

The search API will automatically fall back to database search.

---

## Best Practices

### 1. Indexing Strategy

- **Initial Setup:** Run full reindex after setup
- **Regular Maintenance:** Reindex periodically (weekly/monthly) to catch any missed updates
- **After Bulk Updates:** Reindex after bulk product imports or updates

### 2. Geo-Location

- Ensure all sellers have accurate latitude/longitude
- Update seller locations when they move
- Products automatically inherit seller location during indexing

### 3. Performance

- Use appropriate batch sizes (50-100 for most cases)
- Index during low-traffic periods for large datasets
- Monitor Meilisearch server resources

### 4. Monitoring

- Regularly check index stats via API
- Monitor search performance and response times
- Set up alerts for indexing failures

### 5. Security

- Always use master key in production
- Restrict Meilisearch server access to application server only
- Use HTTPS for Meilisearch in production

### 6. Backup

- Meilisearch data is stored in `meili_data` directory
- Include this in your backup strategy
- Consider regular index exports for disaster recovery

---

## Architecture

### How It Works

1. **Product Model Events:**
   - On `saved`: Index product if approved and active
   - On `deleted`: Remove from index

2. **MeilisearchService:**
   - Handles all Meilisearch operations
   - Prepares documents with seller geo-location
   - Manages index configuration

3. **Search Flow:**
   - Check if Meilisearch is enabled
   - If enabled, search Meilisearch
   - If disabled or fails, fallback to database search
   - Format and return results

### Data Flow

```
Product Created/Updated
    ↓
Product Model Event (saved)
    ↓
MeilisearchService::indexProduct()
    ↓
Load Seller Relationship
    ↓
Extract Seller Latitude/Longitude
    ↓
Prepare Document with _geo field
    ↓
Index to Meilisearch
```

---

## Support

For issues or questions:

1. Check this documentation
2. Review application logs: `storage/logs/laravel.log`
3. Check Meilisearch server logs
4. Verify configuration in `.env`
5. Test Meilisearch connection: `curl http://127.0.0.1:7700/health`

---

## Changelog

### Version 1.0.0
- Initial Meilisearch integration
- Full-text search support
- Geo-location search using seller location
- Automatic product synchronization
- Fallback to database search
- Admin API endpoints for index management
- Artisan command for bulk indexing

---

**Last Updated:** January 2025

