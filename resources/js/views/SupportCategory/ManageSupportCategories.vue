<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('manage_support_categories') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('manage_support_categories') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-6">
                                    <h4 class="mb-0">{{ __('support_categories') }}</h4>
                                </div>
                                <div class="col-12 col-md-6 text-md-end mt-2 mt-md-0">
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-primary btn-sm" @click="create_new=true" v-b-tooltip.hover :title="__('add_new_category')">
                                            <i class="fa fa-plus"></i> <span class="d-none d-sm-inline">{{ __('add_category') }}</span>
                                        </button>
                                        <button class="btn btn-info btn-sm" @click="toggleOrderMode" v-b-tooltip.hover :title="__('set_order')">
                                            <i class="fa" :class="isOrderMode ? 'fa-save' : 'fa-edit'"></i>
                                            <span class="d-none d-sm-inline">{{ isOrderMode ? __('save_order') : __('set_order') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <b-row class="mb-3 g-2">
                                <b-col cols="12" sm="12" md="8" offset-md="4" lg="4" offset-lg="8">
                                    <label class="form-label small">{{ __('search') }}</label>
                                    <div class="input-group">
                                        <b-form-input
                                            id="filter-input"
                                            v-model="filter"
                                            type="search"
                                            :placeholder="__('search')"
                                            class="form-control"
                                        ></b-form-input>
                                        <button class="btn btn-primary" type="button" v-b-tooltip.hover :title="__('refresh')" @click="getCategories()">
                                            <i class="fa fa-refresh" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </b-col>
                            </b-row>

                            <b-table
                                :items="categories"
                                :fields="fields"
                                :filter="filter"
                                :filter-included-fields="filterOn"
                                :sort-by.sync="sortBy"
                                :sort-desc.sync="sortDesc"
                                :sort-direction="sortDirection"
                                :bordered="true"
                                :busy="isLoading"
                                stacked="md"
                                show-empty
                                small>
                                <template #table-busy>
                                    <div class="text-center text-black my-2">
                                        <b-spinner class="align-middle"></b-spinner>
                                        <strong>{{ __('loading') }}...</strong>
                                    </div>
                                </template>

                                <template #cell(icon)="row">
                                    <i :class="row.item.icon || 'fa fa-folder'" v-if="row.item.icon"></i>
                                    <span v-else>-</span>
                                </template>

                                <template #cell(parent)="row">
                                    <span v-if="row.item.parent">{{ row.item.parent.name }}</span>
                                    <span v-else class="text-muted">Main Category</span>
                                </template>

                                <template #cell(applicable_to)="row">
                                    <span class='badge bg-primary' v-if="row.item.applicable_to == 'both'">{{ __('both') }}</span>
                                    <span class='badge bg-success' v-if="row.item.applicable_to == 'seller'">{{ __('seller') }}</span>
                                    <span class='badge bg-info' v-if="row.item.applicable_to == 'delivery_boy'">{{ __('delivery_boy') }}</span>
                                    <span class='badge bg-secondary' v-if="!row.item.applicable_to">{{ __('both') }}</span>
                                </template>

                                <template #cell(status)="row">
                                    <span class='badge bg-success' v-if="row.item.status == 1">Activated</span>
                                    <span class='badge bg-danger' v-if="row.item.status == 0">Deactivated</span>
                                </template>

                                <template #cell(order)="row">
                                    <template v-if="isOrderMode">
                                        <b-form-input
                                            type="number"
                                            v-model.number="row.item.order"
                                            min="0"
                                            class="order-input"
                                            @change="validateOrder(row.item)"
                                        ></b-form-input>
                                    </template>
                                    <template v-else>
                                        {{ row.item.order }}
                                    </template>
                                </template>

                                <template #cell(actions)="row">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button class="btn btn-primary" @click="edit_record = row.item" v-b-tooltip.hover :title="__('edit')"><i class="fa fa-pencil-alt"></i></button>
                                        <button class="btn btn-danger" @click="deleteCategory(row.index,row.item.id)" v-b-tooltip.hover :title="__('delete')"><i class="fa fa-trash"></i></button>
                                    </div>
                                </template>
                            </b-table>

                            <b-row class="align-items-center mt-3">
                                <b-col cols="12" sm="6" md="3" lg="2" class="mb-2 mb-md-0">
                                    <b-form-group
                                        :label="__('per_page')"
                                        label-for="per-page-select"
                                        label-size="sm"
                                        class="mb-0">
                                        <b-form-select
                                            id="per-page-select"
                                            v-model="perPage"
                                            :options="pageOptions"
                                            size="sm"
                                            class="form-control form-select"
                                        ></b-form-select>
                                    </b-form-group>
                                </b-col>
                                <b-col cols="12" sm="6" md="9" lg="10" class="text-center text-md-end">
                                    <div class="mb-2 mb-md-0">
                                        <small class="text-muted">{{__('total_records')}}: <strong>{{ totalRows }}</strong></small>
                                    </div>
                                    <b-pagination
                                        v-model="currentPage"
                                        :total-rows="totalRows"
                                        :per-page="perPage"
                                        align="fill"
                                        size="sm"
                                        class="my-0 justify-content-center justify-content-md-end"
                                        @change="getCategories"
                                    ></b-pagination>
                                </b-col>
                            </b-row>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit -->
        <app-edit-record
            v-if="create_new || edit_record"
            :record="edit_record"
            @modalClose="hideModal()"
        ></app-edit-record>
    </div>
</template>

<script>
import EditRecord from './Edit.vue';

export default {
    components: {
        'app-edit-record': EditRecord
    },
    data: function() {
        return {
            fields: [
                { key: 'id', label: __('id'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'name', label: __('name'), class: 'text-center', sortable: true },
                { key: 'icon', label: __('icon'), class: 'text-center' },
                { key: 'parent', label: __('parent_category'), class: 'text-center', sortable: true },
                { key: 'applicable_to', label: __('applicable_to'), class: 'text-center', sortable: true },
                { key: 'status', label: __('status'), class: 'text-center' },
                { key: 'order', label: __('order'), class: 'text-center' },
                { key: 'actions', label: __('actions'), class: 'text-center'}
            ],
            totalRows: 1,
            currentPage: 1,
            perPage: this.$perPage,
            pageOptions: this.$pageOptions,
            sortBy: 'id',
            sortDesc: false,
            sortDirection: 'asc',
            filter: null,
            filterOn: [],
            page: 1,
            categories: [],
            isLoading: false,
            create_new: null,
            edit_record: null,
            isOrderMode: false
        }
    },
    methods: {
        getCategories() {
            this.isLoading = true;
            const params = {
                offset: this.currentPage,
                limit: this.perPage,
                filter: this.filter
            };
            axios.get(this.$apiUrl + '/support-tickets/categories/all', { params })
                .then((response) => {
                    this.isLoading = false;
                    let data = response.data;
                    this.categories = data.data;
                    this.totalRows = data.total;
                })
                .catch((error) => {
                    this.isLoading = false;
                    this.showMessage('error', 'Failed to load categories');
                });
        },

        toggleOrderMode() {
            if (this.isOrderMode) {
                // Save the order when exiting order mode
                this.updateCategoryOrder();
            } else {
                // Make sure we have the latest data when entering order mode
                this.getCategories();
            }
            this.isOrderMode = !this.isOrderMode;
        },

        validateOrder(item) {
            // Ensure order is a non-negative number
            if (item.order < 0) {
                item.order = 0;
            }
        },

        updateCategoryOrder() {
            const orderData = this.categories.map((category) => ({
                id: category.id,
                order: category.order
            }));
            
                    axios.post(this.$apiUrl + '/support-tickets/categories/update-order', { categories: orderData })
                .then((response) => {
                    this.showMessage('success', 'Category order updated successfully');
                    this.getCategories();
                })
                .catch((error) => {
                    this.showMessage('error', 'Failed to update category order');
                    this.getCategories();
                });
        },

        deleteCategory(index, id) {
            this.$swal.fire({
                title: "Are you Sure?",
                text: "You want be able to revert this",
                confirmButtonText: "Yes, Sure",  
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true;
                    let postData = {
                        id: id
                    }
                    axios.delete(this.$apiUrl + '/support-tickets/categories/' + id + '/delete')
                        .then((response) => {
                            this.isLoading = false;
                            let data = response.data;
                            if (data.status === 1) {
                                this.categories.splice(index, 1);
                                this.totalRows--;
                                this.showMessage('success', data.message);
                            } else {
                                this.showMessage('error', data.message);
                            }
                        })
                        .catch((error) => {
                            this.isLoading = false;
                            this.showMessage('error', 'Failed to delete category');
                        });
                }
            });
        },

        showCreateModal() {
            let create = this.$route.params.create;
            if(create) {
                this.create_new = true;
            }
        },

        hideModal() {
            this.create_new = false;
            this.edit_record = false;
            this.$router.push({path: '/manage_support_categories'});
        }
    },
    created: function() {
        this.showCreateModal();
        this.$eventBus.$on('supportCategorySaved', (message) => {
            this.showMessage("success", message);
            this.getCategories();
            this.create_new = null;
        });
        this.getCategories();
    },
    watch: {
        $route(to, from) {
            this.showCreateModal();
        },
        currentPage(newPage) {
            this.getCategories();
        },
        perPage(newPerPage) {
            this.getCategories();
        }
    }
};
</script>

<style scoped>
.order-input {
    width: 80px;
    text-align: center;
}

@media (max-width: 768px) {
    .card-header h4 {
        font-size: 1.1rem;
    }
    .table {
        font-size: 0.85rem;
    }
    .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    .order-input {
        width: 60px;
    }
}
</style>


