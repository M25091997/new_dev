<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" scrollable no-close-on-backdrop no-fade static>
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">{{ __('save') }}
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row">
                <div class="form-group">
                    <label>{{ __('name') }}</label>
                    <input type="text" class="form-control" required v-model="name" :placeholder="__('enter_attribute_name')">
                </div>
                <div class="form-group">
                    <label>{{ __('label') }}</label>
                    <input type="text" class="form-control" required v-model="label" :placeholder="__('enter_attribute_label')">
                </div>
                <div class="form-group">
                    <label>{{ __('type') }}</label>
                    <select v-model="type" class="form-control form-select" required>
                        <option value="">{{ __('select_type') }}</option>
                        <option value="string">{{ __('string') }}</option>
                        <option value="number">{{ __('number') }}</option>
                        <option value="boolean">{{ __('boolean') }}</option>
                        <option value="select">{{ __('select') }}</option>
                        <option value="multiselect">{{ __('multiselect') }}</option>
                    </select>
                </div>
                <div class="form-group" v-if="type === 'select' || type === 'multiselect'">
                    <label>{{ __('options') }}</label>
                    <textarea class="form-control" v-model="optionsText" :placeholder="__('enter_options_comma_separated')" rows="3"></textarea>
                    <small class="text-muted">{{ __('options_help_text') }}</small>
                </div>
        <div class="form-group">
            <label>{{ __('categories') }}</label>
            
            <!-- Single Category Selection -->
            <div class="category-selection-container">
                <!-- Search Input -->
                <div class="search-container mb-3">
                    <label class="form-label small text-muted">{{ __('search_categories') }}</label>
                    <div class="input-group">
                        <input 
                            type="text" 
                            v-model="categorySearchQuery" 
                            class="form-control" 
                            :placeholder="__('type_to_search_categories')"
                            @input="onSearchInput"
                        >
                        <div class="input-group-append">
                            <span class="input-group-text">
                                <i class="fa fa-search"></i>
                            </span>
                        </div>
                    </div>
                    <small class="text-muted" v-if="categorySearchQuery">
                        {{ __('showing_results_for') }}: "{{ categorySearchQuery }}"
                    </small>
                </div>
                
                <!-- Category Dropdown -->
                <div class="dropdown-container">
                    <label class="form-label small text-muted">{{ __('select_category_to_add') }}</label>
                    <select 
                        v-model="singleCategorySelection" 
                        class="form-control form-select" 
                        @change="addSingleCategory"
                    >
                        <option value="">{{ __('select_category_to_add') }}</option>
                        <option v-for="category in filteredCategories" :key="category.id" :value="category.id">
                            {{ category.name }} {{ category.parent_id > 0 ? '(Sub)' : '(Main)' }}
                        </option>
                    </select>
                    <div class="mt-2 d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-primary" @click="addSingleCategory" :disabled="!singleCategorySelection">
                            <i class="fa fa-plus"></i> {{ __('add_category') }}
                        </button>
                        <small class="text-muted" v-if="filteredCategories.length === 0 && categorySearchQuery">
                            {{ __('no_categories_found') }}
                        </small>
                        <small class="text-muted" v-else-if="filteredCategories.length > 0">
                            {{ filteredCategories.length }} {{ __('categories_available') }}
                        </small>
                    </div>
                </div>
            </div>
            
            <small class="text-muted">{{ __('select_categories_one_by_one') }}</small>
            
            <!-- Selected Categories Display -->
            <div v-if="selectedCategoryIds && selectedCategoryIds.length > 0" class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="text-muted small mb-0">{{ __('selected_categories') }} ({{ selectedCategoryIds.length }}):</label>
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="clearAllCategories" title="Clear All">
                        <i class="fa fa-trash"></i> Clear All
                    </button>
                </div>
                <div class="selected-items-container">
                    <span v-for="categoryId in selectedCategoryIds" :key="'cat-' + categoryId" class="badge badge-primary me-1 mb-1 d-inline-flex align-items-center">
                        {{ getCategoryName(categoryId) }}
                        <button type="button" class="btn btn-sm btn-outline-light ms-2 remove-btn" @click="removeCategory(categoryId)" title="Remove">
                            <i class="fa fa-times"></i>
                        </button>
                    </span>
                </div>
            </div>
        </div>

                <div class="form-group">
                    <label>{{ __('selected_category_ids') }}</label>
                    <input type="text" class="form-control" v-model="selectedCategoryIds" readonly 
                           :placeholder="__('category_ids_will_appear_here')">
                    <small class="text-muted">{{ __('comma_separated_ids_will_be_saved') }}</small>
                </div>
            </div>
            <button ref="dummy_submit" style="display:none;"></button>
        </form>
    </b-modal>
</template>

<script>
import axios from 'axios';

export default {
    props: ['record'],
    data: function () {
        return {
            isLoading: false,
            id: this.record ? this.record.id : null,
            name: this.record ? this.record.name : '',
            label: this.record ? this.record.label : '',
            type: this.record ? this.record.type : '',
            optionsText: this.record && this.record.options ? this.record.options.join(', ') : '',
            allCategories: [],
            selectedCategoryIds: this.record && this.record.category_ids ? this.record.category_ids.split(',').map(id => id.trim()).filter(id => id) : [],
            singleCategorySelection: '',
            categorySearchQuery: '',
        };
    },
    
    computed: {
        modal_title: function () {
            let title = this.id ? __('edit_attribute') : __('add_attribute');
            return title;
        },
        availableCategories: function () {
            // Filter out already selected categories
            return this.allCategories.filter(category => 
                !this.selectedCategoryIds.includes(category.id.toString())
            );
        },
        filteredCategories: function () {
            // First filter out already selected categories
            let categories = this.availableCategories;
            
            // Then filter by search query if provided
            if (this.categorySearchQuery.trim()) {
                const searchTerm = this.categorySearchQuery.toLowerCase().trim();
                categories = categories.filter(category => 
                    category.name.toLowerCase().includes(searchTerm)
                );
            }
            
            return categories;
        },
    },
    methods: {
        showModal() {
            this.$refs['my-modal'].show()
        },
        hideModal() {
            this.$refs['my-modal'].hide()
        },
        saveRecord: function () {
            let vm = this;
            this.isLoading = true;
            let formData = new FormData();
            if (this.id) {
                formData.append('id', this.id);
            }
            formData.append('name', this.name);
            formData.append('label', this.label);
            formData.append('type', this.type);
            // Convert optionsText to JSON array if needed
            if (this.type === 'select' || this.type === 'multiselect') {
                let optionsArr = this.optionsText.split(',').map(opt => opt.trim()).filter(opt => opt);
                formData.append('options', JSON.stringify(optionsArr));
            } else {
                formData.append('options', null);
            }
            // Add selected category IDs as comma-separated string
            const categoryIdsString = Array.isArray(this.selectedCategoryIds) ? this.selectedCategoryIds.join(',') : this.selectedCategoryIds;
            formData.append('category_ids', categoryIdsString);
            let url = this.$apiUrl + '/products/attributes/save';
            if (this.id) {
                url = this.$apiUrl + '/products/attributes/update';
            }
            axios.post(url, formData).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.$eventBus.$emit('recordSaved', data.message);
                    this.hideModal();
                } else {
                    vm.showError(data.message);
                    vm.isLoading = false;
                }
            }).catch(error => {
                vm.isLoading = false;
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                } else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
            });
        },
        loadCategories() {
            // Use all_for_clone endpoint to get all categories
            axios.get(this.$apiUrl + '/categories/all_for_clone').then(response => {
                console.log('All Categories API Response:', response.data);
                this.allCategories = response.data.data || [];
                console.log('All categories loaded:', this.allCategories);
                
                // If editing existing record, set the categories
                if (this.record && this.record.category_ids) {
                    this.loadExistingCategoryData();
                }
            }).catch(error => {
                console.error('Error loading categories:', error);
            });
        },
        
        // Get category name by ID
        getCategoryName(categoryId) {
            const category = this.allCategories.find(cat => cat.id.toString() === categoryId.toString());
            return category ? category.name : `Category ${categoryId}`;
        },
        
        // Remove category
        removeCategory(categoryId) {
            this.selectedCategoryIds = this.selectedCategoryIds.filter(id => id.toString() !== categoryId.toString());
        },
        
        // Clear all categories
        clearAllCategories() {
            this.selectedCategoryIds = [];
        },
        
        // Add single category
        addSingleCategory() {
            if (!this.singleCategorySelection) return;
            
            const categoryId = this.singleCategorySelection.toString();
            
            // Check if category is already selected
            if (!this.selectedCategoryIds.includes(categoryId)) {
                this.selectedCategoryIds.push(categoryId);
            }
            
            // Reset the selection and search
            this.singleCategorySelection = '';
            this.categorySearchQuery = '';
        },
        
        // Handle search input
        onSearchInput() {
            // Clear single category selection when searching
            if (this.singleCategorySelection) {
                this.singleCategorySelection = '';
            }
        },
        
        loadExistingCategoryData() {
            if (!this.record || !this.record.category_ids) return;
            
            const categoryIds = this.record.category_ids.split(',').map(id => id.trim()).filter(id => id);
            this.selectedCategoryIds = categoryIds;
        }
    },
    mounted() {
        console.log('Edit component mounted, loading categories...');
        console.log('API URL:', this.$apiUrl);
        console.log('Current user token:', localStorage.getItem('token'));
        console.log('Record data:', this.record);
        this.loadCategories();
        this.showModal();
    },
    
}
</script>

<style scoped>
.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.text-muted {
    font-size: 0.875rem;
}

select[multiple] {
    min-height: 120px;
}

select[multiple] option {
    padding: 8px 12px;
    margin: 2px 0;
}

/* Selected items display styles */
.selected-items-container {
    margin-top: 0.5rem;
}

.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 500;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 0.375rem;
}

.badge-primary {
    color: #fff;
    background-color: #007bff;
}

.badge-success {
    color: #fff;
    background-color: #28a745;
}

.btn-close {
    background: none;
    border: none;
    padding: 0;
    margin: 0;
    cursor: pointer;
    opacity: 0.7;
}

.btn-close:hover {
    opacity: 1;
}

.btn-close-white {
    color: #fff;
}

/* Remove button styling */
.remove-btn {
    padding: 0.125rem 0.25rem;
    font-size: 0.75rem;
    line-height: 1;
    border-radius: 0.25rem;
    border: 1px solid rgba(255, 255, 255, 0.3);
    background-color: rgba(255, 255, 255, 0.1);
    color: #fff;
    transition: all 0.15s ease-in-out;
}

.remove-btn:hover {
    background-color: rgba(255, 255, 255, 0.2);
    border-color: rgba(255, 255, 255, 0.5);
    color: #fff;
    transform: scale(1.1);
}

.remove-btn:focus {
    box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
}

/* Badge improvements */
.badge {
    font-size: 0.875rem;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    font-weight: 500;
}

.badge-primary {
    background-color: #007bff;
    color: #fff;
}

.badge-success {
    background-color: #28a745;
    color: #fff;
}

/* Category selection container styling */
.category-selection-container {
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 1rem;
    background-color: #f8f9fa;
    margin-bottom: 1rem;
}

.category-selection-container .form-label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #495057;
}

/* Search container styling */
.search-container {
    background-color: #fff;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 0.75rem;
}

.search-container .input-group {
    margin-bottom: 0.5rem;
}

.search-container .form-control {
    border: 1px solid #ced4da;
    border-radius: 0.375rem 0 0 0.375rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

.search-container .form-control:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.search-container .input-group-text {
    background-color: #f8f9fa;
    border: 1px solid #ced4da;
    border-left: 0;
    border-radius: 0 0.375rem 0.375rem 0;
    color: #6c757d;
}

/* Dropdown container styling */
.dropdown-container {
    background-color: #fff;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 0.75rem;
}

.dropdown-container select {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    background-color: #fff;
}

.dropdown-container select:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.dropdown-container .btn {
    font-size: 0.875rem;
    padding: 0.375rem 0.75rem;
}

.dropdown-container .btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

</style>
