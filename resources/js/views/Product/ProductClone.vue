<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('clone_product') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/manage_products">{{ __('manage_products') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/manage_products">{{ __('manage_products') }}</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('clone_product') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('clone_product') }}</h4>
                            <span class="pull-right">
                                <template v-if="$roleSeller == login_user.role.name">
                                    <router-link to="/seller/manage_products" class="btn btn-primary" v-b-tooltip.hover title="Manage Product">{{ __('manage_products') }}</router-link>
                                </template>
                                <template v-else>
                                    <router-link to="/manage_products" class="btn btn-primary" v-b-tooltip.hover title="Manage Product">{{ __('manage_products') }}</router-link>
                                </template>
                            </span>
                        </div>

                                                 <div class="card-body">
                             <!-- Filters -->
                                                          <div class="row mb-4">
                                 <div class="col-12">
                                     <h6 class="text-muted mb-3">{{ __('filter_products') }}</h6>
                                 </div>
                                 <div class="col-md-3">
                                    <label>{{ __('filter_by_products_category') }}</label>
                                    <select @change="getRecords()" v-model="category" class="form-control form-select">
                                        <option value="">{{ __('all_categories') }}</option>
                                        <option v-for="category in categories" :value="category.id"
                                                :class="category.parent_id == 0 ? 'main-category' : 'sub-category'">
                                            {{ category.parent_id == 0 ? category.name : '└ ' + category.name }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label>{{ __('filter_products_by_seller') }}</label>
                                    <select @change="getRecords()" v-model="seller" class="form-control form-select">
                                        <option value="">{{ __('all_sellers') }}</option>
                                        <option v-for="seller in sellers" :value="seller.id">{{ seller.store_name }} ({{ seller.name }})</option>
                                    </select>
                                </div>
                                                                 <div class="col-md-3">
                                     <label>{{ __('search') }}</label>
                                     <input type="text" class="form-control" v-model="filter" @input="debounceSearch" :placeholder="__('search_products')">
                                 </div>
                                <div class="col-md-3">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn btn-primary btn-block" @click="getRecords()">
                                        <i class="fa fa-refresh"></i> {{ __('refresh') }}
                                    </button>
                                </div>
                            </div>

                                                         <!-- Products Table -->
                             <div class="table-responsive">
                                 <div v-if="isLoading" class="text-center py-4">
                                     <div class="spinner-border text-primary" role="status">
                                         <span class="visually-hidden">Loading...</span>
                                     </div>
                                     <p class="mt-2">Loading products...</p>
                                 </div>
                                                                  <table v-else class="table table-hover">
                                     <thead class="table-light">
                                         <tr>
                                             <th class="border-0">{{ __('product_name') }}</th>
                                             <th class="border-0">{{ __('seller') }}</th>
                                             <th class="border-0">{{ __('category') }}</th>
                                             <th class="border-0">{{ __('status') }}</th>
                                             <th class="border-0 text-center">{{ __('actions') }}</th>
                                         </tr>
                                     </thead>
                                    <tbody>
                                                                                 <tr v-for="product in products" :key="product.id" class="align-middle">
                                             <td>
                                                 <div class="d-flex align-items-center">
                                                     <img :src="product.image_url" alt="Product" class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover; border: 1px solid #e9ecef;">
                                                     <div>
                                                         <h6 class="mb-1">{{ product.name }}</h6>
                                                         <small class="text-muted">ID: {{ product.id }}</small>
                                                     </div>
                                                 </div>
                                             </td>
                                             <td>
                                                 <div>
                                                     <strong>{{ product.seller_name }}</strong>
                                                     <br>
                                                     <small class="text-muted">{{ product.seller_store }}</small>
                                                 </div>
                                             </td>
                                             <td>
                                                 <div>
                                                     <span class="badge bg-primary">{{ product.category_name }}</span>
                                                     <br>
                                                     <small class="text-muted mt-1 d-block">
                                                         <i class="fa fa-sitemap me-1"></i>
                                                         {{ product.category_path }}
                                                     </small>
                                                 </div>
                                             </td>
                                             <td>
                                                 <span v-if="product.is_approved == 1" class="badge bg-success">{{ __('approved') }}</span>
                                                 <span v-else class="badge bg-warning">{{ __('pending') }}</span>
                                             </td>
                                             <td class="text-center">
                                                 <div class="btn-group-vertical btn-group-sm" role="group">
                                                     <button class="btn btn-outline-info" @click="viewProduct(product)" v-b-tooltip.hover title="View Product">
                                                         <i class="fa fa-eye"></i>
                                                     </button>
                                                     <button class="btn btn-outline-warning" @click="editProduct(product)" v-b-tooltip.hover title="Edit Product">
                                                         <i class="fa fa-edit"></i>
                                                     </button>
                                                     <button class="btn btn-outline-primary" @click="showCloneModal(product)" v-b-tooltip.hover title="Clone Product">
                                                         <i class="fa fa-copy"></i>
                                                     </button>
                                                 </div>
                                             </td>
                                         </tr>
                                                                         </tbody>
                                 </table>
                                 <div v-if="!isLoading && products.length === 0" class="text-center py-4">
                                     <i class="fa fa-box fa-3x text-muted mb-3"></i>
                                     <h5>No products found</h5>
                                     <p class="text-muted">Try adjusting your filters or search criteria.</p>
                                 </div>
                             </div>

                                                         <!-- Pagination -->
                             <div class="d-flex justify-content-between align-items-center mt-3">
                                 <div class="text-muted">
                                     {{ __('showing') }} {{ pagination.from }} {{ __('to') }} {{ pagination.to }} {{ __('of') }} {{ pagination.total }} {{ __('entries') }}
                                 </div>
                                 <nav v-if="pagination.last_page > 1">
                                     <ul class="pagination pagination-sm">
                                         <!-- Previous Button -->
                                         <li class="page-item" :class="{ disabled: pagination.current_page == 1 }">
                                             <a class="page-link" href="javascript:void(0)" @click="getRecords(pagination.current_page - 1)">
                                                 <i class="fa fa-chevron-left"></i>
                                             </a>
                                         </li>
                                         
                                         <!-- First Page -->
                                         <li v-if="pagination.current_page > 3" class="page-item">
                                             <a class="page-link" href="javascript:void(0)" @click="getRecords(1)">1</a>
                                         </li>
                                         
                                         <!-- Ellipsis -->
                                         <li v-if="pagination.current_page > 4" class="page-item disabled">
                                             <span class="page-link">...</span>
                                         </li>
                                         
                                         <!-- Current Page Range -->
                                         <li v-for="page in getVisiblePages()" :key="page" class="page-item" :class="{ active: page == pagination.current_page }">
                                             <a class="page-link" href="javascript:void(0)" @click="getRecords(page)">{{ page }}</a>
                                         </li>
                                         
                                         <!-- Ellipsis -->
                                         <li v-if="pagination.current_page < pagination.last_page - 3" class="page-item disabled">
                                             <span class="page-link">...</span>
                                         </li>
                                         
                                         <!-- Last Page -->
                                         <li v-if="pagination.current_page < pagination.last_page - 2" class="page-item">
                                             <a class="page-link" href="javascript:void(0)" @click="getRecords(pagination.last_page)">{{ pagination.last_page }}</a>
                                         </li>
                                         
                                         <!-- Next Button -->
                                         <li class="page-item" :class="{ disabled: pagination.current_page == pagination.last_page }">
                                             <a class="page-link" href="javascript:void(0)" @click="getRecords(pagination.current_page + 1)">
                                                 <i class="fa fa-chevron-right"></i>
                                             </a>
                                         </li>
                                     </ul>
                                 </nav>
                             </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

                 <!-- Clone Modal -->
         <div class="modal fade" id="cloneModal" tabindex="-1" role="dialog" aria-labelledby="cloneModalLabel" aria-hidden="true">
             <div class="modal-dialog modal-lg" role="document">
                 <div class="modal-content">
                     <div class="modal-header bg-primary text-white">
                         <h5 class="modal-title" id="cloneModalLabel">
                             <i class="fa fa-copy me-2"></i>{{ __('clone_product') }}
                         </h5>
                         <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                     </div>
                    <div class="modal-body">
                        <div v-if="selectedProduct">
                            <div class="row">
                                <div class="col-md-4">
                                    <img :src="selectedProduct.image_url" alt="Product" class="img-fluid rounded">
                                </div>
                                <div class="col-md-8">
                                    <h5>{{ selectedProduct.name }}</h5>
                                    <p><strong>{{ __('seller') }}:</strong> {{ selectedProduct.seller_name }}</p>
                                                                         <p><strong>{{ __('category') }}:</strong> {{ selectedProduct.category_name }}</p>
                                     <p><strong>{{ __('category_path') }}:</strong> {{ selectedProduct.category_path }}</p>
                                                                         <p><strong>{{ __('description') }}:</strong> {{ getTruncatedDescription(selectedProduct.description) }}</p>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="form-group">
                                <label>{{ __('select_target_seller') }} <span class="text-danger">*</span></label>
                                
                                <!-- Search Input for Sellers -->
                                <div class="input-group mb-2">
                                    <span class="input-group-text">
                                        <i class="fa fa-search"></i>
                                    </span>
                                    <input 
                                        type="text" 
                                        class="form-control" 
                                        v-model="sellerSearch" 
                                        @input="filterSellers"
                                        :placeholder="__('search_sellers_by_name_or_store')"
                                    >
                                </div>
                                
                                <!-- Seller Dropdown -->
                                <select v-model="targetSellerId" class="form-control form-select" required @change="onSellerChange">
                                    <option value="">{{ __('select_seller') }}</option>
                                    <option v-for="seller in filteredSellers" :value="seller.id" :key="seller.id">
                                        {{ getSellerDisplayName(seller) }}
                                        <span v-if="seller.categories" class="text-muted">
                                            - Categories: {{ getSellerCategoriesText(seller) }}
                                        </span>
                                    </option>
                                </select>
                                <small class="text-muted">
                                    {{ __('select_seller_to_clone_product') }}
                                    <span v-if="filteredSellers.length > 0" class="text-info">
                                        ({{ filteredSellers.length }} sellers found)
                                    </span>
                                </small>
                            </div>

                            <!-- Product's Original Category Information -->
                            <div v-if="selectedProduct" class="alert alert-info mt-3">
                                <div class="d-flex">
                                    <i class="fa fa-info-circle me-2 mt-1"></i>
                                    <div>
                                        <strong>{{ __('original_product_category') }}:</strong><br>
                                        <span class="text-muted">{{ __('category') }}:</span> <strong>{{ selectedProduct.category_name }}</strong> (ID: {{ selectedProduct.category_id }})<br>
                                        <span class="text-muted">{{ __('category_path') }}:</span> <strong>{{ selectedProduct.category_path }}</strong>
                                    </div>
                                </div>
                            </div>

                                                         <!-- Seller's Assigned Categories - Hidden as requested -->
                             <div v-if="targetSellerId && selectedProduct" class="form-group mt-3" style="display: none;">
                                 <label>{{ __('seller_assigned_categories') }} <span class="text-danger">*</span></label>
                                 <div class="border rounded p-3 bg-light">
                                     <div v-if="sellerCategories.length === 0" class="text-center text-muted">
                                         <i class="fa fa-exclamation-triangle me-2"></i>
                                         {{ __('no_categories_assigned_to_seller') }}
                                     </div>
                                     <div v-else>
                                         <div class="row">
                                             <div v-for="category in sellerCategories" :key="category.id" class="col-md-6 mb-2">
                                                 <div class="form-check">
                                                                                                          <input 
                                                          class="form-check-input" 
                                                          type="radio" 
                                                          :id="'category_' + category.id"
                                                          :value="category.id"
                                                          v-model="selectedCategoryId"
                                                      >
                                                     <label class="form-check-label" :for="'category_' + category.id">
                                                         <div class="d-flex align-items-center">
                                                             <span class="badge bg-primary me-2">{{ category.name }}</span>
                                                             <span v-if="category.id == selectedProduct.category_id" class="badge bg-success me-2">
                                                                 <i class="fa fa-check"></i> {{ __('original_category') }}
                                                             </span>
                                                             <span v-if="isCategoryCompatible(category)" class="badge bg-info me-2">
                                                                 <i class="fa fa-check"></i> {{ __('compatible') }}
                                                             </span>
                                                             <span v-else class="badge bg-warning me-2">
                                                                 <i class="fa fa-exclamation"></i> {{ __('incompatible') }}
                                                             </span>
                                                         </div>
                                                         <small class="text-muted d-block mt-1">
                                                             <i class="fa fa-sitemap me-1"></i>
                                                             {{ getCategoryPath(category) }}
                                                         </small>
                                                     </label>
                                                 </div>
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                                 <small class="text-muted">{{ __('select_category_for_cloned_product') }}</small>
                             </div>

                                                         <div v-if="targetSellerId && isCategoryAssigned" class="alert alert-success mt-3">
                                 <div class="d-flex">
                                     <i class="fa fa-check-circle me-2 mt-1"></i>
                                     <div>
                                         <strong>Category Assignment Valid!</strong><br>
                                         <span class="text-muted">Product Category:</span> <strong>{{ selectedProduct.category_name }}</strong> (ID: {{ selectedProduct.category_id }})<br>
                                         <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.assignmentType === 'exact'" class="text-success">
                                             ✅ Seller has exact category "{{ selectedProduct.category_name }}" assigned
                                         </span>
                                         <span v-else-if="categoryAssignmentDetails && categoryAssignmentDetails.assignmentType === 'parent'" class="text-success">
                                             ✅ Seller has parent category "{{ categoryAssignmentDetails.parentCategory }}" assigned
                                         </span>
                                         <span v-else-if="categoryAssignmentDetails && categoryAssignmentDetails.assignmentType === 'grandparent'" class="text-success">
                                             ✅ Seller has grandparent category "{{ categoryAssignmentDetails.grandparentCategory }}" assigned
                                         </span>
                                     </div>
                                 </div>
                             </div>
                            
                                                         <div v-if="targetSellerId && !isCategoryAssigned" class="alert alert-warning mt-3">
                                 <div class="d-flex">
                                     <i class="fa fa-exclamation-triangle me-2 mt-1"></i>
                                     <div>
                                         <strong>Category Assignment Issue:</strong><br>
                                         <span class="text-muted">Product Category:</span> <strong>{{ selectedProduct.category_name }}</strong> (ID: {{ selectedProduct.category_id }})<br>
                                         <span class="text-muted">Full Category Path:</span> <strong>{{ selectedProduct.category_path }}</strong><br>
                                         <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.parentCategory" class="text-muted">
                                             Parent Category: <strong>{{ categoryAssignmentDetails.parentCategory }}</strong> (ID: {{ categoryAssignmentDetails.parentCategoryId }})<br>
                                         </span>
                                         <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.grandparentCategory" class="text-muted">
                                             Grandparent Category: <strong>{{ categoryAssignmentDetails.grandparentCategory }}</strong> (ID: {{ categoryAssignmentDetails.grandparentCategoryId }})<br>
                                         </span>
                                         <span class="text-muted">Seller Assigned Categories:</span> 
                                         <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.assignedCategories.length > 0">
                                             <strong>{{ categoryAssignmentDetails.assignedCategories.join(', ') }}</strong>
                                         </span>
                                         <span v-else class="text-danger">
                                             <strong>No categories assigned to this seller</strong>
                                         </span>
                                         <br>
                                         <small class="text-muted mt-2 d-block">
                                             <strong>Solution:</strong> Go to <strong>Sellers Management</strong> and assign any of these categories to seller "{{ categoryAssignmentDetails ? categoryAssignmentDetails.sellerName : '' }}":<br>
                                             • The exact category "{{ selectedProduct.category_name }}" (ID: {{ selectedProduct.category_id }})<br>
                                             <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.parentCategory">
                                             • Or the parent category "{{ categoryAssignmentDetails.parentCategory }}" (ID: {{ categoryAssignmentDetails.parentCategoryId }})<br>
                                             </span>
                                             <span v-if="categoryAssignmentDetails && categoryAssignmentDetails.grandparentCategory">
                                             • Or the grandparent category "{{ categoryAssignmentDetails.grandparentCategory }}" (ID: {{ categoryAssignmentDetails.grandparentCategoryId }})<br>
                                             </span>
                                         </small>
                                     </div>
                                 </div>
                             </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                                                 <button type="button" class="btn btn-primary" @click="cloneProduct" :disabled="!targetSellerId || isCategoryAssigned === false">
                            <i class="fa fa-copy"></i> {{ __('clone_product') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import Auth from '../../Auth.js';

export default {
    data() {
        return {
            products: [],
            categories: [],
            sellers: [],
            availableSellers: [],
            selectedProduct: null,
            targetSellerId: '',
            category: '',
            seller: '',
            filter: '',
            pagination: {
                current_page: 1,
                last_page: 1,
                from: 0,
                to: 0,
                total: 0
            },
            isLoading: false,
            login_user: Auth.user,
            $roleSeller: "Seller",
            searchTimeout: null,
            sellerSearch: '',
            filteredSellers: [],
            selectedCategoryId: null // New: To store the selected category ID for cloning
        }
    },
    computed: {
        isSellerRoute() {
            return this.$route.path.includes('/seller/');
        },
        isCategoryAssigned() {
            if (!this.selectedProduct || !this.targetSellerId) return null;
            
            const targetSeller = this.availableSellers.find(s => s.id == this.targetSellerId);
            if (!targetSeller) return null;
            
            const sellerCategories = targetSeller.categories ? targetSeller.categories.split(',') : [];
            const productCategoryId = this.selectedProduct.category_id.toString();
            
            // First check if seller has the exact category
            if (sellerCategories.includes(productCategoryId)) {
                return true;
            }
            
            // Use seller's categories_objects to find product category hierarchy
            let productCategory = null;
            let parentCategory = null;
            let grandparentCategory = null;
            
            // Find product category from seller's categories_objects
            if (targetSeller.categories_objects && Array.isArray(targetSeller.categories_objects)) {
                productCategory = targetSeller.categories_objects.find(c => c.id == productCategoryId);
                
                if (productCategory && productCategory.parent_id) {
                    // Find parent category
                    parentCategory = targetSeller.categories_objects.find(c => c.id == productCategory.parent_id);
                    
                    if (parentCategory && parentCategory.parent_id) {
                        // Find grandparent category
                        grandparentCategory = targetSeller.categories_objects.find(c => c.id == parentCategory.parent_id);
                    }
                }
            }
            
            // Fallback: try to find from global categories if available
            if (!productCategory && this.categories.length > 0) {
                productCategory = this.categories.find(c => c.id == productCategoryId);
                if (productCategory && productCategory.parent_id) {
                    parentCategory = this.categories.find(c => c.id == productCategory.parent_id);
                    if (parentCategory && parentCategory.parent_id) {
                        grandparentCategory = this.categories.find(c => c.id == parentCategory.parent_id);
                    }
                }
            }
            
            // Check parent category
            if (parentCategory && sellerCategories.includes(parentCategory.id.toString())) {
                return true;
            }
            
            // Check grandparent category
            if (grandparentCategory && sellerCategories.includes(grandparentCategory.id.toString())) {
                return true;
            }
            
            return false;
        },
        categoryAssignmentDetails() {
            if (!this.selectedProduct || !this.targetSellerId) return null;
            
            const targetSeller = this.availableSellers.find(s => s.id == this.targetSellerId);
            if (!targetSeller) return null;
            
            const sellerCategories = targetSeller.categories ? targetSeller.categories.split(',') : [];
            const productCategoryId = this.selectedProduct.category_id.toString();
            

            
            // Use seller's categories_objects to find product category hierarchy
            let productCategory = null;
            let parentCategory = null;
            let grandparentCategory = null;
            
            // Find product category from seller's categories_objects
            if (targetSeller.categories_objects && Array.isArray(targetSeller.categories_objects)) {
                productCategory = targetSeller.categories_objects.find(c => c.id == productCategoryId);
                
                if (productCategory && productCategory.parent_id) {
                    // Find parent category
                    parentCategory = targetSeller.categories_objects.find(c => c.id == productCategory.parent_id);
                    
                    if (parentCategory && parentCategory.parent_id) {
                        // Find grandparent category
                        grandparentCategory = targetSeller.categories_objects.find(c => c.id == parentCategory.parent_id);
                    }
                }
            }
            
            // Fallback: try to find from global categories if available
            if (!productCategory && this.categories.length > 0) {
                productCategory = this.categories.find(c => c.id == productCategoryId);
                if (productCategory && productCategory.parent_id) {
                    parentCategory = this.categories.find(c => c.id == productCategory.parent_id);
                    if (parentCategory && parentCategory.parent_id) {
                        grandparentCategory = this.categories.find(c => c.id == parentCategory.parent_id);
                    }
                }
            }
            
            // Check assignment status at all levels
            const hasExactCategory = sellerCategories.includes(productCategoryId);
            const hasParentCategory = parentCategory ? sellerCategories.includes(parentCategory.id.toString()) : false;
            const hasGrandparentCategory = grandparentCategory ? sellerCategories.includes(grandparentCategory.id.toString()) : false;
            const isAssigned = hasExactCategory || hasParentCategory || hasGrandparentCategory;
            
            // Determine assignment type
            let assignmentType = 'none';
            if (hasExactCategory) assignmentType = 'exact';
            else if (hasParentCategory) assignmentType = 'parent';
            else if (hasGrandparentCategory) assignmentType = 'grandparent';
            
            return {
                sellerName: targetSeller.name,
                productCategory: this.selectedProduct.category_name,
                productCategoryId: productCategoryId,
                productCategoryPath: this.selectedProduct.category_path,
                parentCategory: parentCategory ? parentCategory.name : null,
                parentCategoryId: parentCategory ? parentCategory.id : null,
                grandparentCategory: grandparentCategory ? grandparentCategory.name : null,
                grandparentCategoryId: grandparentCategory ? grandparentCategory.id : null,
                sellerCategories: sellerCategories,
                assignedCategories: targetSeller.categories_array && Array.isArray(targetSeller.categories_array) ? targetSeller.categories_array : sellerCategories.map(cat => cat.name),
                hasExactCategory: hasExactCategory,
                hasParentCategory: hasParentCategory,
                hasGrandparentCategory: hasGrandparentCategory,
                isAssigned: isAssigned,
                assignmentType: assignmentType
            };
        },
        sellerCategories() {
            if (!this.targetSellerId) return [];
            const targetSeller = this.availableSellers.find(s => s.id == this.targetSellerId);
            if (!targetSeller || !targetSeller.categories) return [];
            
            // Use the new categories_objects array if available
            if (targetSeller.categories_objects && Array.isArray(targetSeller.categories_objects)) {
                return targetSeller.categories_objects.sort((a, b) => a.name.localeCompare(b.name));
            }
            
            // Fallback: create category objects from IDs
            const categoryIds = targetSeller.categories.split(',');
            const categories = categoryIds.map(id => {
                const category = this.categories.find(c => c.id == id);
                return {
                    id: parseInt(id),
                    name: category ? category.name : `Category ${id}`,
                    parent_id: category ? category.parent_id : null
                };
            }).filter(Boolean);
            
            // Sort categories by name for better UX
            return categories.sort((a, b) => a.name.localeCompare(b.name));
        }
    },
    mounted() {
        this.getCategories();
        this.getSellers();
        this.getRecords();
    },
    methods: {
        getRecords(page = 1) {
            this.isLoading = true;
            let url = this.$apiUrl + '/products/for_cloning?page=' + page;
            
            if (this.category) {
                url += '&category_id=' + this.category;
            }
            if (this.seller) {
                url += '&seller_id=' + this.seller;
            }
            if (this.filter) {
                url += '&search=' + this.filter;
            }

            // Add authentication header
            const config = {
                headers: {
                    'Authorization': 'Bearer ' + localStorage.getItem('token')
                }
            };

            axios.get(url, config).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.products = data.data.data;
                    this.pagination = {
                        current_page: data.data.current_page,
                        last_page: data.data.last_page,
                        from: data.data.from,
                        to: data.data.to,
                        total: data.data.total
                    };
                }
                this.isLoading = false;
            }).catch(error => {
                this.isLoading = false;
                this.showError("Something went wrong!");
            });
        },
        getCategories() {
            const config = {
                headers: {
                    'Authorization': 'Bearer ' + localStorage.getItem('token')
                }
            };
            
            // Try the simple categories endpoint first
            axios.get(this.$apiUrl + '/categories/all_for_clone', config).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.categories = data.data;
                }
            }).catch(error => {
                // Fallback to original endpoint
                axios.get(this.$apiUrl + '/categories', config).then(res => {
                    let data = res.data;
                    if (data.status === 1) {
                        this.categories = data.data;
                    }
                }).catch(err => {
                    // Set empty array to prevent errors
                    this.categories = [];
                });
            });
        },
        getSellers() {
            axios.get(this.$apiUrl + '/seller/sellers_with_categories').then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.sellers = data.data;
                    this.availableSellers = data.data;
                    this.filteredSellers = data.data; // Initialize filtered sellers
                }
            }).catch(error => {
                // Handle error silently
            });
        },
        filterSellers() {
            if (!this.sellerSearch.trim()) {
                this.filteredSellers = this.availableSellers;
                return;
            }
            
            const searchTerm = this.sellerSearch.toLowerCase();
            this.filteredSellers = this.availableSellers.filter(seller => {
                const name = (seller.name || '').toLowerCase();
                const storeName = (seller.store_name || '').toLowerCase();
                const displayName = this.getSellerDisplayName(seller).toLowerCase();
                
                return name.includes(searchTerm) || 
                       storeName.includes(searchTerm) || 
                       displayName.includes(searchTerm);
            });
        },
        getSellerCategoriesText(seller) {
            if (!seller.categories) return 'No categories assigned';
            
            // Use the categories_objects array if available (most reliable)
            if (seller.categories_objects && Array.isArray(seller.categories_objects)) {
                return seller.categories_objects.map(cat => cat.name).join(', ');
            }
            
            // Fallback: use categories_array if available
            if (seller.categories_array && Array.isArray(seller.categories_array)) {
                return seller.categories_array.join(', ');
            }
            
            // Final fallback: try to map category IDs to names
            const categoryIds = seller.categories.split(',');
            const categoryNames = categoryIds.map(id => {
                const category = this.categories.find(c => c.id == id);
                return category ? category.name : `Category ${id}`;
            });
            
            return categoryNames.join(', ');
        },
        getSellerDisplayName(seller) {
            // Handle different scenarios for seller name display
            const storeName = seller.store_name ? seller.store_name.trim() : '';
            const name = seller.name ? seller.name.trim() : '';
            
            // If both store_name and name exist
            if (storeName && name) {
                return `${storeName} (${name})`;
            }
            
            // If only store_name exists
            if (storeName && !name) {
                return storeName;
            }
            
            // If only name exists
            if (name && !storeName) {
                return name;
            }
            
            // If neither exists, use ID
            return `Seller ID: ${seller.id}`;
        },
        isSellerCompatible(seller) {
            if (!this.selectedProduct) return false;
            
            const sellerCategories = seller.categories ? seller.categories.split(',') : [];
            const productCategoryId = this.selectedProduct.category_id.toString();
            
            // Check if seller has exact category
            if (sellerCategories.includes(productCategoryId)) {
                return true;
            }
            
            // Check if seller has parent category
            const productCategory = this.categories.find(c => c.id == productCategoryId);
            if (productCategory && productCategory.parent_id && productCategory.parent_id != 0) {
                return sellerCategories.includes(productCategory.parent_id.toString());
            }
            
            return false;
        },
        isCategoryCompatible(category) {
            if (!this.selectedProduct) return false;
            const productCategoryId = this.selectedProduct.category_id.toString();
            
            // Check if this is the exact category
            if (category.id.toString() === productCategoryId) {
                return true;
            }
            
            // Check if this category is a parent of the product's category
            const productCategory = this.categories.find(c => c.id == productCategoryId);
            if (productCategory && productCategory.parent_id && productCategory.parent_id.toString() === category.id.toString()) {
                return true;
            }
            
            // Check if this category is a grandparent of the product's category
            if (productCategory && productCategory.parent_id) {
                const parentCategory = this.categories.find(c => c.id == productCategory.parent_id);
                if (parentCategory && parentCategory.parent_id && parentCategory.parent_id.toString() === category.id.toString()) {
                    return true;
                }
            }
            
            return false;
        },
        getCategoryPath(category) {
            let path = category.name;
            let parent = this.categories.find(c => c.id == category.parent_id);
            while (parent) {
                path = parent.name + ' > ' + path;
                parent = this.categories.find(c => c.id == parent.parent_id);
            }
            return path;
        },
        onSellerChange() {
            this.selectedCategoryId = null; // Reset selected category when seller changes
            
            // Auto-select the product's category if it's available in seller's categories
            if (this.selectedProduct && this.targetSellerId) {
                const productCategoryId = this.selectedProduct.category_id;
                const sellerCategoryIds = this.sellerCategories.map(cat => cat.id);
                
                if (sellerCategoryIds.includes(productCategoryId)) {
                    this.selectedCategoryId = productCategoryId;
                }
            }
        },
                 showCloneModal(product) {
             this.selectedProduct = product;
             this.targetSellerId = '';
             this.selectedCategoryId = null; // Reset selected category on modal open
             $('#cloneModal').modal('show');
         },
         viewProduct(product) {
             // Navigate to product view page
             if (this.isSellerRoute) {
                 this.$router.push(`/seller/manage_products/view/${product.id}`);
             } else {
                 this.$router.push(`/manage_products/view/${product.id}`);
             }
         },
         editProduct(product) {
             // Navigate to product edit page
             if (this.isSellerRoute) {
                 this.$router.push(`/seller/manage_products/edit/${product.id}`);
             } else {
                 this.$router.push(`/manage_products/edit/${product.id}`);
             }
         },
                 cloneProduct() {
             if (!this.targetSellerId) {
                 this.showError("Please select a target seller");
                 return;
             }
 
             if (this.isCategoryAssigned === false) {
                 this.showError("The selected seller is not assigned to the product's category. Please assign the category to the seller first.");
                 return;
             }
 
             this.isLoading = true;
             
             const formData = new FormData();
             formData.append('product_id', this.selectedProduct.id);
             formData.append('seller_id', this.targetSellerId);
             formData.append('category_id', this.selectedProduct.category_id); // Use original product category

            const config = {
                headers: {
                    'Authorization': 'Bearer ' + localStorage.getItem('token'),
                    'Content-Type': 'multipart/form-data'
                }
            };

            axios.post(this.$apiUrl + '/products/clone', formData, config).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.showSuccess(data.message);
                    $('#cloneModal').modal('hide');
                    this.getRecords();
                } else {
                    this.showError(data.message);
                }
                this.isLoading = false;
            }).catch(error => {
                this.isLoading = false;
                this.showError("Something went wrong while cloning the product!");
            });
        },
        showSuccess(message) {
            this.$swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message,
                confirmButtonColor: '#37a279'
            });
        },
        showError(message) {
            this.$swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message,
                confirmButtonColor: '#d33'
            });
        },
        debounceSearch() {
            // Clear existing timeout
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }
            
            // Set new timeout
            this.searchTimeout = setTimeout(() => {
                this.getRecords(1); // Reset to first page when searching
            }, 500); // Wait 500ms after user stops typing
        },
                 getVisiblePages() {
             const current = this.pagination.current_page;
             const last = this.pagination.last_page;
             const delta = 2;
             
             let start = Math.max(1, current - delta);
             let end = Math.min(last, current + delta);
             
             // Adjust start and end to always show 5 pages when possible
             if (end - start < 4) {
                 if (start === 1) {
                     end = Math.min(last, start + 4);
                 } else {
                     start = Math.max(1, end - 4);
                 }
             }
             
             const pages = [];
             for (let i = start; i <= end; i++) {
                 pages.push(i);
             }
             return pages;
         },
         getTruncatedDescription(description) {
             if (!description) return '';
             
             // Remove HTML tags
             const plainText = description.replace(/<[^>]*>/g, '');
             
             // Truncate to 100 characters and add ellipsis if longer
             if (plainText.length > 100) {
                 return plainText.substring(0, 100) + '...';
             }
             
             return plainText;
         }
    }
}
</script>

<style scoped>
.table img {
    max-width: 60px;
    max-height: 60px;
    object-fit: cover;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.pagination-sm .page-link {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.modal-content {
    border: none;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.btn-group-vertical .btn {
    border-radius: 0.25rem !important;
    margin-bottom: 2px;
}

.btn-group-vertical .btn:last-child {
    margin-bottom: 0;
}

.btn-group-vertical .btn:hover {
    transform: translateY(-1px);
    transition: transform 0.2s ease;
}

/* Category selection styling */
.form-check-input:disabled + .form-check-label {
    opacity: 0.6;
    cursor: not-allowed;
}

.form-check-input:checked + .form-check-label {
    background-color: rgba(0, 123, 255, 0.1);
    border-radius: 0.25rem;
    padding: 0.5rem;
}

.category-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

.category-path {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

/* Category filter styling */
.main-category {
    font-weight: bold;
    color: #2c3e50;
    background-color: #ecf0f1;
}

.sub-category {
    color: #7f8c8d;
    padding-left: 20px;
    background-color: #f8f9fa;
}

select option.main-category {
    font-weight: bold;
    color: #2c3e50;
    background-color: #ecf0f1;
}

select option.sub-category {
    color: #7f8c8d;
    padding-left: 20px;
    background-color: #f8f9fa;
}

/* Additional styling for better visual hierarchy */
select option.main-category:hover {
    background-color: #d5dbdb;
}

select option.sub-category:hover {
    background-color: #e9ecef;
}

/* Custom styling for the select dropdown */
.form-select option {
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
}

.form-select option:last-child {
    border-bottom: none;
}
</style>
