<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('attributes') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('attributes') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-md-12 order-md-1 order-last">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('attributes') }}</h4>
                        <span class="pull-right">
                            <button class="btn btn-primary" @click="edit_record = true">{{ __('add_attribute') }}</button>
                        </span>
                    </div>
                    <div class="card-body">
                        <b-row class="mb-2">
                            <b-col md="3" offset-md="8">
                                <h6 class="box-title">{{ __('search') }}</h6>
                                <b-form-input id="filter-input" v-model="filter" type="search"
                                    :placeholder="__('search')" @input="getRecords()"></b-form-input>
                            </b-col>
                            <b-col md="1" class="text-center">
                                <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')"
                                    @click="getRecords()">
                                    <i class="fa fa-refresh" aria-hidden="true"></i>
                                </button>
                            </b-col>
                        </b-row>
                        <b-table :items="attributes" :fields="fields" :filter="filter"
                            :filter-included-fields="filterOn" :sort-by.sync="sortBy" :sort-desc.sync="sortDesc"
                            :sort-direction="sortDirection" :bordered="true" :busy="isLoading" stacked="md" show-empty
                            small>
                            <template #table-busy>
                                <div class="text-center text-black my-2">
                                    <b-spinner class="align-middle"></b-spinner>
                                    <strong>{{ __('loading') }}...</strong>
                                </div>
                            </template>

                            <template #cell(id)="row">
                                {{ row.item.id }}
                            </template>

                            <template #cell(name)="row">
                                <strong>{{ row.item.name }}</strong>
                            </template>

                            <template #cell(label)="row">
                                {{ row.item.label }}
                            </template>

                            <template #cell(type)="row">
                                <span class="badge bg-info">{{ row.item.type }}</span>
                            </template>

            <template #cell(options)="row">
                <span v-if="row.item.options && row.item.options.length">
                    {{ row.item.options.join(', ') }}
                </span>
                <span v-else>-</span>
            </template>

            <template #cell(categories)="row">
                <span v-if="row.item.category_names && row.item.category_names.length">
                    {{ row.item.category_names.join(', ') }}
                </span>
                <span v-else>-</span>
            </template>

                            <template #cell(actions)="row">
                                <button class="btn btn-sm btn-primary" @click="edit_record = row.item" v-b-tooltip.hover
                                    :title="__('edit')">
                                    <i class="fa fa-pencil-alt"></i>
                                </button>
                            </template>
                        </b-table>
                        <b-row>
                            <b-col md="2" class="my-1">
                                <b-form-group :label="__('per_page')" label-for="per-page-select" label-align-sm="right"
                                    label-size="sm" class="mb-0">
                                    <b-form-select id="per-page-select" v-model="perPage" :options="pageOptions"
                                        size="sm" class="form-control form-select"></b-form-select>
                                </b-form-group>
                            </b-col>
                            <b-col md="4" class="my-1" offset-md="6">
                                <label>{{ __('total_records') }} :- {{ totalRows }} </label>
                                <b-pagination v-model="currentPage" :total-rows="totalRows" :per-page="perPage"
                                    align="fill" size="sm" class="my-0"></b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit -->
        <app-edit-record v-if="edit_record" :record="edit_record" @modalClose="edit_record = null"></app-edit-record>
    </div>
</template>

<script>
import { VuejsDatatableFactory } from 'vuejs-datatable';
import EditRecord from './Edit.vue';

export default {
    components: {
        VuejsDatatableFactory,
        'app-edit-record': EditRecord,
    },
    data() {
        return {
            fields: [
            { key: 'id', label: __('id'), class: 'text-center', sortable: true, sortDirection: 'desc' },
            { key: 'name', label: __('name'), class: 'text-left' },
            { key: 'label', label: __('label'), class: 'text-left' },
            { key: 'type', label: __('type'), class: 'text-center' },
            { key: 'options', label: __('options'), class: 'text-left' },
            { key: 'categories', label: __('categories'), class: 'text-left' },
            { key: 'actions', label: __('actions'), class: 'text-center' }
            ],
            totalRows: 0,
            currentPage: 1,
            perPage: this.$perPage || 10,
            pageOptions: this.$pageOptions || [5, 10, 15, 20],
            sortBy: '',
            sortDesc: false,
            sortDirection: 'asc',
            filter: null,
            filterOn: ['name', 'label'],
            isLoading: false,
            attributes: [],
            edit_record: null,
            categories: [],
        }
    },
    created() {
        this.$eventBus.$on('recordSaved', (message) => {
            this.showMessage('success', message);
            this.getRecords();
        });
        this.loadCategories();
        this.getRecords();
    },
    watch: {
        currentPage() {
            this.getRecords();
        },
        perPage() {
            this.getRecords();
        }
    },
    methods: {
        getRecords() {
            this.isLoading = true;
            axios.get(this.$apiUrl + '/products/attributes', {
                params: {
                    page: this.currentPage,
                    per_page: this.perPage,
                    filter: this.filter
                }
            }).then((response) => {
                this.isLoading = false;
                const data = response.data;
                // Parse options and map category names for each attribute
                this.attributes = data.data.map(attr => {
                    if (typeof attr.options === 'string' && attr.options) {
                        try {
                            attr.options = JSON.parse(attr.options);
                        } catch (e) {
                            attr.options = [];
                        }
                    }
                    
                    // Map comma-separated category IDs to category names
                    if (attr.category_ids) {
                        const categoryIds = attr.category_ids.split(',').map(id => parseInt(id.trim())).filter(id => !isNaN(id));
                        attr.category_names = categoryIds.map(id => {
                            const category = this.categories.find(cat => cat.id === id);
                            return category ? category.name : `Category ${id}`;
                        });
                    } else {
                        attr.category_names = [];
                    }
                    
                    return attr;
                });
                this.totalRows = data.total;
            }).catch(() => {
                this.isLoading = false;
            });
        },
        loadCategories() {
            // Load active categories for mapping category IDs to names
            axios.get(this.$apiUrl + '/categories/all_for_clone').then(response => {
                this.categories = response.data.data || [];
                console.log('Categories loaded for mapping:', this.categories.length);
            }).catch(error => {
                console.error('Error loading categories for mapping:', error);
            });
        }
    }
}
</script>

<style scoped>
.badge {
    font-size: 0.75rem;
}

.text-muted {
    color: #6c757d !important;
}

.small {
    font-size: 0.875rem;
}
</style>
