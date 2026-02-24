<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('colors') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('colors') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('colors') }}</h4>
                    <span class="pull-right">
                        <button class="btn btn-primary" @click="edit_record=true">{{ __('add_color') }}</button>
                    </span>
                </div>
                <div class="card-body">
                    <b-row class="mb-2">
                        <b-col md="3" offset-md="8">
                            <h6 class="box-title">{{ __('search') }}</h6>
                            <b-form-input
                                id="filter-input"
                                v-model="filter"
                                type="search"
                                :placeholder="__('search')"
                                @input="getRecords()"
                            ></b-form-input>
                        </b-col>
                        <b-col md="1" class="text-center">
                            <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getRecords()">
                                <i class="fa fa-refresh" aria-hidden="true"></i>
                            </button>
                        </b-col>
                    </b-row>
                    <b-table
                        :items="colors"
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

                        <template #cell(id)="row">
                            {{ row.item.id }}
                        </template>

                        <template #cell(color_code)="row">
                            <div class="multiple-colors-container">
                                <div v-if="isMultipleColors(row.item.color_code)" class="multiple-colors">
                                    <div 
                                        v-for="(colorCode, index) in parseColorCodes(row.item.color_code)" 
                                        :key="index" 
                                        class="color-preview multiple-color-preview" 
                                        :style="{ backgroundColor: colorCode }"
                                        v-b-tooltip.hover 
                                        :title="colorCode"
                                    ></div>
                                    <span v-if="parseColorCodes(row.item.color_code).length === 1" class="single-color-text">
                                        {{ parseColorCodes(row.item.color_code)[0] }}
                                    </span>
                                </div>
                                <div v-else class="single-color">
                                    <div class="color-preview" :style="{ backgroundColor: row.item.color_code }"></div>
                                    {{ row.item.color_code }}
                                </div>
                            </div>
                        </template>

                        <template #cell(status)="row">
                            <span v-if="row.item.status == 1" class="badge bg-success">Active</span>
                            <span v-else class="badge bg-danger">Deactive</span>
                        </template>

                        <template #cell(actions)="row">
                            <button class="btn btn-sm btn-primary" @click="edit_record = row.item" v-b-tooltip.hover :title="__('edit')">
                                <i class="fa fa-pencil-alt"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" @click="deleteRecord(row.index, row.item.id)" v-b-tooltip.hover :title="__('delete')">
                                <i class="fa fa-trash"></i>
                            </button>
                        </template>
                    </b-table>
                    <b-row>
                        <b-col md="2" class="my-1">
                            <b-form-group
                                :label="__('per_page')"
                                label-for="per-page-select"
                                label-align-sm="right"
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
                        <b-col md="4" class="my-1" offset-md="6">
                            <label>{{ __('total_records') }} :- {{ totalRows }} </label>
                            <b-pagination
                                v-model="currentPage"
                                :total-rows="totalRows"
                                :per-page="perPage"
                                align="fill"
                                size="sm"
                                class="my-0"
                            ></b-pagination>
                        </b-col>
                    </b-row>
                </div>
            </div>
        </div>

        <!-- Add / Edit -->
        <app-edit-record
            v-if="edit_record"
            :record="edit_record"
            @modalClose="edit_record = null"
        ></app-edit-record>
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
                { key: 'name', label: __('name'), class: 'text-center' },
                { key: 'color_code', label: __('color_code'), class: 'text-center' },
                { key: 'status', label: __('status'), class: 'text-center' },
                { key: 'actions', label: __('actions') }
            ],
            totalRows: 0,
            currentPage: 1,
            perPage: this.$perPage || 10,
            pageOptions: this.$pageOptions || [5, 10, 15, 20],
            sortBy: '',
            sortDesc: false,
            sortDirection: 'asc',
            filter: null,
            filterOn: ['name'],
            isLoading: false,
            colors: [],
            edit_record: null,
        }
    },
    created() {
        this.$eventBus.$on('recordSaved', (message) => {
            this.showMessage('success', message);
            this.getRecords();
        });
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
            axios.get(this.$apiUrl + '/products/colors', {
                params: {
                    page: this.currentPage,
                    per_page: this.perPage,
                    filter: this.filter
                }
            }).then((response) => {
                this.isLoading = false;
                const data = response.data;
                this.colors = data.data;
                this.totalRows = data.total;
            }).catch(() => {
                this.isLoading = false;
            });
        },
        deleteRecord(index, id) {
            this.$swal.fire({
                title: "Are you Sure?",
                text: "You won't be able to revert this",
                confirmButtonText: "Yes, Sure",
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true;
                    axios.post(this.$apiUrl + '/products/colors/delete', { id })
                        .then((response) => {
                            this.isLoading = false;
                            this.colors.splice(index, 1);
                            this.showMessage('success', response.data.message);
                        }).catch(() => {
                            this.isLoading = false;
                        });
                }
            });
        },
        parseColorCodes(colorCodeString) {
            try {
                const parsed = JSON.parse(colorCodeString);
                if (Array.isArray(parsed)) {
                    return parsed;
                }
            } catch (e) {
                // If not JSON, treat as single color code
                return [colorCodeString];
            }
            return [colorCodeString];
        },
        isMultipleColors(colorCodeString) {
            try {
                const parsed = JSON.parse(colorCodeString);
                return Array.isArray(parsed);
            } catch (e) {
                return false;
            }
        },
    }
};
</script>

<style scoped>
.color-preview {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 10px;
    border: 1px solid #ddd;
}

.multiple-colors-container {
    display: flex;
    align-items: center;
}

.multiple-colors {
    display: flex;
    gap: 5px;
    align-items: center;
}

.multiple-color-preview {
    width: 25px;
    height: 25px;
    margin-right: 0;
    border: 1px solid #ccc;
    transition: transform 0.2s ease;
}

.multiple-color-preview:hover {
    transform: scale(1.1);
    border-color: #007bff;
}

.single-color {
    display: flex;
    align-items: center;
}

.single-color-text {
    margin-left: 8px;
    font-size: 12px;
    color: #666;
}
</style> 