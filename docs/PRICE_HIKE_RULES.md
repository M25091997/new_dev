# Price Hike Rules Documentation

## Overview

Price Hike Rules ek powerful feature hai jo aapko products ki customer-facing prices ko automatically increase karne ki permission deta hai based on price ranges. Yeh feature sirf customer-facing views par apply hota hai, seller panel mein original prices hi dikhate hain.

## Kaise Kaam Karta Hai

### Basic Concept

1. **Product ka discounted_price check hota hai** - Original discounted_price ke basis par
2. **Active rules check hoti hain** - System dekhta hai ki koi active rule match karti hai ya nahi
3. **Hike amount add hota hai** - Agar rule match karti hai, toh hike amount add ho jata hai
4. **Final price limit** - Final price kabhi bhi main product price se zyada nahi hota

### Example

**Scenario:**
- Product ka `price` (main price) = ₹600
- Product ka `discounted_price` = ₹520
- Active Rule: Range ₹300-₹600, Hike Amount ₹20

**Result:**
- **Customer ko dikhega:** ₹540 (₹520 + ₹20)
- **Seller ko dikhega:** ₹520 (original price)
- **Final price ₹600 se kam hai** ✓

## Database Structure

### Table: `price_hike_rules`

```sql
CREATE TABLE price_hike_rules (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    min_price DECIMAL(10,2) NOT NULL COMMENT 'Minimum discounted_price for this rule',
    max_price DECIMAL(10,2) NOT NULL COMMENT 'Maximum discounted_price for this rule',
    hike_amount DECIMAL(10,2) NOT NULL COMMENT 'Amount to add to discounted_price',
    is_enabled TINYINT DEFAULT 1 COMMENT '1=Enabled, 0=Disabled',
    apply_to_grocery TINYINT DEFAULT 1 COMMENT '1=Apply to grocery products, 0=Exclude grocery products',
    sort_order INT DEFAULT 0 COMMENT 'Order for rule evaluation',
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

## Rule Configuration

### Fields Explanation

#### 1. **Min Price & Max Price**
- Product ka `discounted_price` inke beech mein hona chahiye
- Example: Min ₹300, Max ₹600 = ₹300 se ₹600 tak ke products par apply hoga

#### 2. **Hike Amount**
- Fixed amount jo add hoga
- Example: ₹20 = har matching product par ₹20 add ho jayega

#### 3. **Is Enabled**
- `1` = Rule active hai (apply hogi)
- `0` = Rule disabled hai (apply nahi hogi)

#### 4. **Apply To Grocery**
- `1` = Sirf Grocery products par apply (getGroceryCategoryIds wale products)
- `0` = Sirf Non-Grocery products par apply

#### 5. **Sort Order**
- Priority determine karta hai
- **Lower number = Higher priority** (pehle check hota hai)
- Example: sort_order = 1 wali rule pehle check hogi, phir sort_order = 2 wali

## Rule Evaluation Logic

### Step-by-Step Process

1. **Active Rules Fetch:**
   ```php
   // Only enabled rules are fetched
   PriceHikeRule::where('is_enabled', 1)
       ->orderBy('sort_order', 'asc')
       ->get();
   ```

2. **Product Category Check:**
   ```php
   // Check if product is grocery
   $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
   $isGrocery = in_array($categoryId, $groceryCategoryIds);
   ```

3. **Rule Matching:**
   ```php
   // Check each rule in sort_order sequence
   foreach ($rules as $rule) {
       // Check if rule applies to this product type
       if ($isGrocery && $rule->apply_to_grocery == 0) continue;
       if (!$isGrocery && $rule->apply_to_grocery == 1) continue;
       
       // Check if price falls in range
       if ($discountedPrice >= $rule->min_price && 
           $discountedPrice <= $rule->max_price) {
           // Match found!
           $hikedPrice = $discountedPrice + $rule->hike_amount;
           
           // Ensure it doesn't exceed main price
           if ($hikedPrice > $mainPrice) {
               $hikedPrice = $mainPrice;
           }
           
           return $hikedPrice;
       }
   }
   ```

4. **Final Price Return:**
   - Agar koi rule match nahi karti, original discounted_price return hota hai
   - Agar rule match karti hai, hike amount add hoke return hota hai
   - Final price kabhi bhi main price se zyada nahi hota

## Priority System (Sort Order)

### Example Scenario

**Rules:**
- Rule 1: sort_order = 1, Range ₹0-₹500, Hike ₹10
- Rule 2: sort_order = 2, Range ₹300-₹600, Hike ₹20

**Product:** discounted_price = ₹400

**Result:**
- System pehle Rule 1 check karega (sort_order = 1)
- Rule 1 match → ₹10 add → Final: ₹410
- Rule 2 check nahi hogi (kyunki pehli rule already apply ho chuki hai)

**Important:** Ek product par sirf ek hi rule apply hoti hai - jo pehle match karti hai.

## Grocery vs Non-Grocery

### Grocery Products

Grocery products wo hain jo `getGroceryCategoryIds()` function se aate hain:
- Main categories: 190, 39, 14, 316, 604, 13, 15, 17, 156
- Plus unki saari subcategories

**Example:**
- Rule: `apply_to_grocery = 1`
- Product: Category ID 190 (Grocery)
- Result: Rule apply hogi ✓

### Non-Grocery Products

Baki sab products jo grocery category mein nahi hain.

**Example:**
- Rule: `apply_to_grocery = 0`
- Product: Category ID 50 (Electronics)
- Result: Rule apply hogi ✓

## Where Price Hikes Are Applied

### Customer-Facing APIs (Hike Applied ✓)

1. **Product Listings:**
   - `ProductApiController::getProducts()`
   - `ProductApiController::getProduct()`
   - `ShopApiController::getShopData()` (recommended & best seller products)
   - `GroceryController::getNearbyProducts()`
   - `GroceryController::searchProducts()`
   - `SectionsApiController::getSections()`

2. **Cart:**
   - `CartApiController::getCartItems()`
   - `CartApiController::getGuestCart()`

3. **Order Placement:**
   - `OrderApiController::placeOrder()`
   - Price calculation during checkout

4. **Helper Functions:**
   - `CommonHelper::getProductVariant()` (with `applyPriceHike = true`)
   - `CommonHelper::calculateTotalAmount()` (with `applyPriceHike = true`)

### Seller-Facing APIs (No Hike ✗)

- Seller dashboard APIs
- Seller product management
- Seller commission calculations
- All seller panel views

## Performance Optimization

### Caching

Rules are cached for **1 hour** to improve performance:

```php
$cacheKey = 'price_hike_rules_active';
$rules = Cache::remember($cacheKey, 3600, function () {
    return PriceHikeRule::getActiveRules();
});
```

**Cache Clear:**
- Jab bhi rule create/update/delete hoti hai
- Cache automatically clear ho jata hai

## API Endpoints

### Admin Panel APIs

#### 1. Get All Rules
```
GET /api/price_hike_rules
Response: { status: 1, data: [...] }
```

#### 2. Get Single Rule
```
GET /api/price_hike_rules/{id}
Response: { status: 1, data: {...} }
```

#### 3. Create Rule
```
POST /api/price_hike_rules/save
Body: {
    min_price: 300,
    max_price: 600,
    hike_amount: 20,
    is_enabled: 1,
    apply_to_grocery: 1,
    sort_order: 1
}
```

#### 4. Update Rule
```
POST /api/price_hike_rules/update/{id}
Body: { ... same as create ... }
```

#### 5. Delete Rule
```
POST /api/price_hike_rules/delete/{id}
```

#### 6. Toggle Status
```
POST /api/price_hike_rules/toggle-status/{id}
Response: { status: 1, data: { is_enabled: 0/1 } }
```

## Usage Examples

### Example 1: Basic Rule

**Rule Setup:**
- Min Price: ₹300
- Max Price: ₹600
- Hike Amount: ₹20
- Apply To: Grocery Products
- Status: Enabled
- Sort Order: 1

**Product:**
- discounted_price: ₹520
- price: ₹600
- category_id: 190 (Grocery)

**Result:**
- Customer sees: ₹540 (₹520 + ₹20)
- Seller sees: ₹520

### Example 2: Multiple Rules

**Rule 1:**
- Range: ₹0-₹300, Hike: ₹5, Sort: 1

**Rule 2:**
- Range: ₹301-₹600, Hike: ₹20, Sort: 2

**Product:**
- discounted_price: ₹250

**Result:**
- Rule 1 matches (sort_order = 1, checked first)
- Customer sees: ₹255 (₹250 + ₹5)

### Example 3: Price Limit Protection

**Rule:**
- Range: ₹300-₹600, Hike: ₹100

**Product:**
- discounted_price: ₹520
- price: ₹550 (main price is less)

**Result:**
- Calculated: ₹520 + ₹100 = ₹620
- But ₹620 > ₹550 (main price)
- **Final:** ₹550 (limited to main price)

### Example 4: Grocery vs Non-Grocery

**Rule 1:**
- Range: ₹0-₹500, Hike: ₹10
- Apply To: Grocery (1)

**Rule 2:**
- Range: ₹0-₹500, Hike: ₹15
- Apply To: Non-Grocery (0)

**Grocery Product (Category 190):**
- discounted_price: ₹400
- Result: Rule 1 applies → ₹410

**Electronics Product (Category 50):**
- discounted_price: ₹400
- Result: Rule 2 applies → ₹415

## Best Practices

### 1. Non-Overlapping Ranges
✅ **Good:**
- Rule 1: ₹0-₹300
- Rule 2: ₹301-₹600
- Rule 3: ₹601-₹1000

❌ **Avoid:**
- Rule 1: ₹0-₹500
- Rule 2: ₹300-₹600 (overlaps!)

### 2. Sort Order Priority
✅ **Good:**
- Use sequential numbers: 1, 2, 3, 4...
- Lower numbers for higher priority

❌ **Avoid:**
- Random numbers: 5, 2, 8, 1 (confusing!)

### 3. Testing
✅ **Good:**
1. Create rule with `is_enabled = 0`
2. Test the rule
3. Enable when satisfied

❌ **Avoid:**
- Directly enabling without testing

### 4. Price Validation
✅ **Always ensure:**
- Max price >= Min price
- Final hiked price doesn't exceed main price (system handles this automatically)

## Troubleshooting

### Issue: Price hike not applying

**Check:**
1. Rule is enabled (`is_enabled = 1`)
2. Product's discounted_price falls in range
3. Product category matches `apply_to_grocery` setting
4. Cache is cleared (if recently updated rule)

### Issue: Wrong rule applying

**Check:**
1. Sort order of rules
2. Price ranges (may be overlapping)
3. `apply_to_grocery` setting

### Issue: Price exceeds main price

**Solution:**
- System automatically limits to main price
- Check if hike amount is too high for the range

## Admin Panel Access

### Navigation
1. Login to Admin Panel
2. Go to **Price Hike Rules** in sidebar
3. Click **Manage Price Hike Rules**

### Features
- View all rules in table
- Add new rule
- Edit existing rule
- Enable/Disable toggle
- Delete rule
- Search and filter

## Code Locations

### Backend Files

1. **Model:**
   - `app/Models/PriceHikeRule.php`

2. **Controller:**
   - `app/Http/Controllers/API/PriceHikeRuleApiController.php`

3. **Helper:**
   - `app/Helpers/CommonHelper.php`
     - `applyPriceHike()`
     - `applyPriceHikeToVariant()`

4. **Migration:**
   - `database/migrations/2025_01_31_000000_create_price_hike_rules_table.php`

5. **Seeder:**
   - `database/seeders/PriceHikeRuleSeeder.php`

### Frontend Files

1. **Vue Components:**
   - `resources/js/views/PriceHikeRules/PriceHikeRules.vue`
   - `resources/js/views/PriceHikeRules/Edit.vue`

2. **Routes:**
   - `resources/js/router/index.js`

3. **Menu:**
   - `resources/js/containers/TheContainer.vue`

### Applied In (Customer APIs)

1. `app/Http/Controllers/API/Customer/ProductApiController.php`
2. `app/Http/Controllers/API/Customer/ShopApiController.php`
3. `app/Http/Controllers/API/Customer/GroceryController.php`
4. `app/Http/Controllers/API/Customer/CartApiController.php`
5. `app/Http/Controllers/API/Customer/OrderApiController.php`
6. `app/Http/Controllers/API/Customer/SectionsApiController.php`

## Important Notes

1. **Seller Protection:** Sellers ko kabhi bhi hiked price nahi dikhata - unhe original prices hi dikhte hain commission calculation ke liye

2. **Price Limit:** Hiked price kabhi bhi main product price se zyada nahi hota - system automatically limit kar deta hai

3. **One Rule Per Product:** Ek product par sirf ek hi rule apply hoti hai (pehli matching rule)

4. **Cache:** Rules 1 hour ke liye cache hote hain performance ke liye

5. **Real-time Updates:** Rule create/update/delete par cache automatically clear hota hai

## Summary

Price Hike Rules ek flexible system hai jo:
- ✅ Customer-facing prices ko automatically adjust karta hai
- ✅ Price ranges ke basis par different hike amounts apply kar sakta hai
- ✅ Grocery aur Non-Grocery products ko separately handle karta hai
- ✅ Priority system ke through multiple rules manage karta hai
- ✅ Seller panel ko protect karta hai (original prices dikhate hain)
- ✅ Performance optimized hai (caching)

Yeh feature aapko dynamic pricing strategy implement karne mein help karta hai without products ko individually edit kiye bina.
