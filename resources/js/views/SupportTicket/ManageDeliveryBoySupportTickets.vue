<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('manage_delivery_boy_support_tickets') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('manage_delivery_boy_support_tickets') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-8">
                                    <h4 class="mb-0">{{ __('delivery_boy_support_tickets') }}</h4>
                                </div>
                                <div class="col-12 col-md-4 text-md-end mt-2 mt-md-0">
                                    <button class="btn btn-primary btn-sm w-md-50 w-100 w-md-auto" @click="create_new=true" v-b-tooltip.hover :title="__('add_new_ticket')" v-if="$can('delivery_boy_support_ticket_create')">
                                        <i class="fa fa-plus d-md-none"></i> <span class="d-md-none">{{ __('add_ticket') }}</span>
                                        <span class="d-none d-md-inline">{{ __('add_ticket') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <b-row class="mb-3 g-2">
                                <b-col cols="12" sm="6" md="3" lg="2">
                                    <label class="form-label small">{{ __('filter_by_status') }}</label>
                                    <select v-model="statusFilter" @change="getTickets()" class="form-control form-select">
                                        <option :value="null">{{ __('all_statuses') }}</option>
                                        <option value="open">{{ __('open') }}</option>
                                        <option value="in_progress">{{ __('in_progress') }}</option>
                                        <option value="resolved">{{ __('resolved') }}</option>
                                        <option value="closed">{{ __('closed') }}</option>
                                    </select>
                                </b-col>
                                <b-col cols="12" sm="6" md="3" lg="2">
                                    <label class="form-label small">{{ __('filter_by_priority') }}</label>
                                    <select v-model="priorityFilter" @change="getTickets()" class="form-control form-select">
                                        <option :value="null">{{ __('all_priorities') }}</option>
                                        <option value="low">{{ __('low') }}</option>
                                        <option value="medium">{{ __('medium') }}</option>
                                        <option value="high">{{ __('high') }}</option>
                                    </select>
                                </b-col>
                                <b-col cols="12" sm="12" md="6" lg="4" offset-lg="2">
                                    <label class="form-label small">{{ __('search') }}</label>
                                    <div class="input-group">
                                        <b-form-input
                                            id="filter-input"
                                            v-model="filter"
                                            type="search"
                                            :placeholder="__('search')"
                                            class="form-control"
                                        ></b-form-input>
                                        <button class="btn btn-primary" type="button" v-b-tooltip.hover :title="__('refresh')" @click="getTickets()">
                                            <i class="fa fa-refresh" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </b-col>
                            </b-row>

                            <b-table
                                :items="tickets"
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

                                <template #cell(delivery_boy)="row">
                                    <span v-if="row.item.delivery_boy">{{ row.item.delivery_boy.name }}</span>
                                    <span v-else class="text-muted">-</span>
                                </template>

                                <template #cell(category)="row">
                                    <span v-if="row.item.category">{{ row.item.category.name }}</span>
                                    <span v-else class="text-muted">-</span>
                                </template>

                                <template #cell(status)="row">
                                    <span class='badge bg-warning' v-if="row.item.status == 'open'">{{ __('open') }}</span>
                                    <span class='badge bg-info' v-if="row.item.status == 'in_progress'">{{ __('in_progress') }}</span>
                                    <span class='badge bg-success' v-if="row.item.status == 'resolved'">{{ __('resolved') }}</span>
                                    <span class='badge bg-secondary' v-if="row.item.status == 'closed'">{{ __('closed') }}</span>
                                </template>

                                <template #cell(priority)="row">
                                    <span class='badge bg-secondary' v-if="row.item.priority == 'low'">{{ __('low') }}</span>
                                    <span class='badge bg-warning' v-if="row.item.priority == 'medium'">{{ __('medium') }}</span>
                                    <span class='badge bg-danger' v-if="row.item.priority == 'high'">{{ __('high') }}</span>
                                </template>

                                <template #cell(description)="row">
                                    <span v-if="row.item.description">{{ row.item.description.substring(0, 50) }}{{ row.item.description.length > 50 ? '...' : '' }}</span>
                                    <span v-else class="text-muted">-</span>
                                </template>

                                <template #cell(actions)="row">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button class="btn btn-primary" @click="edit_record = row.item" v-b-tooltip.hover :title="__('edit')" v-if="$can('delivery_boy_support_ticket_update')"><i class="fa fa-pencil-alt"></i></button>
                                        <button class="btn btn-info" @click="viewTicket(row.item)" v-b-tooltip.hover :title="__('view')"><i class="fa fa-eye"></i></button>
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
                                        class="my-0"
                                        @change="getTickets"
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
import EditRecord from './EditDeliveryBoySupportTicket.vue';

export default {
    components: {
        'app-edit-record': EditRecord
    },
    data: function() {
        return {
            fields: [
                { key: 'id', label: __('id'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'delivery_boy', label: __('delivery_boy'), class: 'text-center', sortable: true },
                { key: 'category', label: __('category'), class: 'text-center', sortable: true },
                { key: 'subject', label: __('subject'), class: 'text-center', sortable: true },
                { key: 'description', label: __('description'), class: 'text-center' },
                { key: 'phone_number', label: __('phone_number'), class: 'text-center' },
                { key: 'status', label: __('status'), class: 'text-center' },
                { key: 'priority', label: __('priority'), class: 'text-center' },
                { key: 'created_at', label: __('created_at'), class: 'text-center', sortable: true },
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
            filterOn: ['subject', 'description'],
            page: 1,
            tickets: [],
            isLoading: false,
            create_new: null,
            edit_record: null,
            statusFilter: null,
            priorityFilter: null
        }
    },
    methods: {
        getTickets() {
            this.isLoading = true;
            const params = {
                offset: this.currentPage,
                limit: this.perPage,
            };
            
            if (this.statusFilter) {
                params.status = this.statusFilter;
            }
            
            if (this.priorityFilter) {
                params.priority = this.priorityFilter;
            }
            
            axios.get(this.$apiUrl + '/delivery-boy-support-tickets', { params })
                .then((response) => {
                    this.isLoading = false;
                    let data = response.data;
                    this.tickets = data.data;
                    this.totalRows = data.total;
                })
                .catch((error) => {
                    this.isLoading = false;
                    this.showMessage('error', 'Failed to load tickets');
                });
        },

        viewTicket(ticket) {
            this.edit_record = ticket;
        },

        hideModal() {
            this.create_new = false;
            this.edit_record = false;
            this.getTickets();
        }
    },
    created: function() {
        this.$eventBus.$on('deliveryBoySupportTicketSaved', (message) => {
            this.showMessage("success", message);
            this.getTickets();
            this.create_new = null;
        });
        this.getTickets();
    },
    watch: {
        currentPage(newPage) {
            this.getTickets();
        },
        perPage(newPerPage) {
            this.getTickets();
        }
    }
};
</script>

<style scoped>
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
}

@media (min-width: 768px) {
    .pagination {
        justify-content: flex-end !important;
    }
}
</style>

