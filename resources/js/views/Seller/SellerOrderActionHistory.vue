<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Seller Order Action History</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">Dashboard</router-link></li>
                            <li class="breadcrumb-item"><router-link to="/sellers">Sellers</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">Order Action History</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
        <section class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Accept / Reject / Modified – Summary</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="card bg-success text-white">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-1">Accepted</h6>
                                            <h4 class="mb-0">{{ summary.total_accepted || 0 }}</h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-danger text-white">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-1">Rejected</h6>
                                            <h4 class="mb-0">{{ summary.total_rejected || 0 }}</h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-warning text-dark">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-1">Modified</h6>
                                            <h4 class="mb-0">{{ summary.total_modified || 0 }}</h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-secondary text-white">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-1">Penalty Deducted ({{ $currency }})</h6>
                                            <h4 class="mb-0">{{ summary.total_penalty_deducted || 0 }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">History</h4>
                </div>
                <div class="card-body">
                    <b-row class="mb-3">
                        <b-col md="2">
                            <label class="form-label">Seller</label>
                            <select v-model="filters.seller_id" @change="fetchHistory()" class="form-control form-select">
                                <option value="">All</option>
                                <option v-for="s in sellers" :key="s.id" :value="s.id">{{ s.name }} - {{ s.store_name }}</option>
                            </select>
                        </b-col>
                        <b-col md="2">
                            <label class="form-label">Action</label>
                            <select v-model="filters.action" @change="fetchHistory()" class="form-control form-select">
                                <option value="">All</option>
                                <option value="accept">Accept</option>
                                <option value="reject">Reject</option>
                                <option value="modified">Modified</option>
                            </select>
                        </b-col>
                        <b-col md="2">
                            <label class="form-label">Date From</label>
                            <input v-model="filters.date_from" type="date" class="form-control" @change="fetchHistory()">
                        </b-col>
                        <b-col md="2">
                            <label class="form-label">Date To</label>
                            <input v-model="filters.date_to" type="date" class="form-control" @change="fetchHistory()">
                        </b-col>
                        <b-col md="2" class="d-flex align-items-end">
                            <button class="btn btn-primary" @click="fetchHistory()" :disabled="loading">
                                <i class="fa fa-refresh" :class="{ 'fa-spin': loading }"></i> Refresh
                            </button>
                        </b-col>
                    </b-row>
                    <div class="table-responsive">
                        <b-table
                            :items="list"
                            :fields="fields"
                            :busy="loading"
                            bordered
                            small
                            show-empty
                        >
                            <template #table-busy>
                                <div class="text-center text-black my-2">
                                    <b-spinner class="align-middle"></b-spinner>
                                    <strong>Loading...</strong>
                                </div>
                            </template>
                            <template #cell(seller)="row">
                                <span v-if="row.item.seller">{{ row.item.seller.name }} - {{ row.item.seller.store_name }}</span>
                                <span v-else class="text-muted">-</span>
                            </template>
                            <template #cell(order)="row">
                                <span v-if="row.item.order">#{{ row.item.order.orders_id || row.item.order_id }}</span>
                                <span v-else>#{{ row.item.order_id }}</span>
                            </template>
                            <template #cell(action)="row">
                                <span v-if="row.item.action === 'accept'" class="badge bg-success">Accept</span>
                                <span v-else-if="row.item.action === 'reject'" class="badge bg-danger">Reject</span>
                                <span v-else-if="row.item.action === 'modified'" class="badge bg-warning text-dark">Modified</span>
                                <span v-else class="badge bg-secondary">{{ row.item.action }}</span>
                            </template>
                            <template #cell(order_amount)="row">
                                {{ $currency }}{{ Number(row.item.order_amount || 0).toFixed(2) }}
                            </template>
                            <template #cell(penalty_amount)="row">
                                <span v-if="row.item.penalty_applied && row.item.penalty_amount">
                                    {{ $currency }}{{ Number(row.item.penalty_amount).toFixed(2) }}
                                </span>
                                <span v-else class="text-muted">-</span>
                            </template>
                            <template #cell(created_at)="row">
                                {{ formatDate(row.item.created_at) }}
                            </template>
                        </b-table>
                    </div>
                    <b-row class="mt-2">
                        <b-col md="2">
                            <b-form-select v-model="perPage" :options="[10,20,50]" size="sm" @change="fetchHistory()" class="form-control form-select"></b-form-select>
                        </b-col>
                        <b-col md="6">
                            <b-pagination
                                v-model="currentPage"
                                :total-rows="total"
                                :per-page="perPage"
                                size="sm"
                                align="fill"
                                @input="fetchHistory()"
                            ></b-pagination>
                        </b-col>
                    </b-row>
                </div>
            </div>
        </section>
    </div>
</template>
<script>
export default {
    data() {
        return {
            list: [],
            total: 0,
            currentPage: 1,
            perPage: 20,
            loading: false,
            sellers: [],
            summary: {
                total_accepted: 0,
                total_rejected: 0,
                total_modified: 0,
                total_penalty_deducted: 0,
            },
            filters: {
                seller_id: '',
                action: '',
                date_from: '',
                date_to: '',
            },
            fields: [
                { key: 'id', label: 'ID', sortable: false, class: 'text-center' },
                { key: 'seller', label: 'Seller', class: 'text-center' },
                { key: 'order', label: 'Order', class: 'text-center' },
                { key: 'action', label: 'Action', class: 'text-center' },
                { key: 'order_amount', label: 'Order Amount', class: 'text-center' },
                { key: 'reason', label: 'Reason', tdClass: 'text-left' },
                { key: 'penalty_amount', label: 'Penalty', class: 'text-center' },
                { key: 'created_at', label: 'Date', class: 'text-center' },
            ],
        };
    },
    created() {
        this.fetchSellers();
        this.fetchSummary();
        this.fetchHistory();
    },
    methods: {
        fetchSellers() {
            axios.get(this.$apiUrl + '/seller_order_action_history/sellers')
                .then(res => {
                    if (res.data.status === 1 && res.data.data) {
                        this.sellers = res.data.data;
                    }
                })
                .catch(() => { this.sellers = []; });
        },
        fetchSummary() {
            const params = {};
            if (this.filters.seller_id) params.seller_id = this.filters.seller_id;
            if (this.filters.date_from) params.date_from = this.filters.date_from;
            if (this.filters.date_to) params.date_to = this.filters.date_to;
            axios.get(this.$apiUrl + '/seller_order_action_history/summary', { params })
                .then(res => {
                    if (res.data.status === 1 && res.data.data) {
                        this.summary = res.data.data;
                    }
                })
                .catch(() => {});
        },
        fetchHistory() {
            this.loading = true;
            const params = {
                page: this.currentPage,
                per_page: this.perPage,
            };
            if (this.filters.seller_id) params.seller_id = this.filters.seller_id;
            if (this.filters.action) params.action = this.filters.action;
            if (this.filters.date_from) params.date_from = this.filters.date_from;
            if (this.filters.date_to) params.date_to = this.filters.date_to;
            axios.get(this.$apiUrl + '/seller_order_action_history', { params })
                .then(res => {
                    this.loading = false;
                    if (res.data.status === 1 && res.data.data) {
                        const payload = res.data.data;
                        this.list = payload.list || [];
                        this.total = payload.total != null ? payload.total : res.data.total || 0;
                    } else {
                        this.list = [];
                        this.total = 0;
                    }
                    this.fetchSummary();
                })
                .catch(() => {
                    this.loading = false;
                    this.list = [];
                    this.total = 0;
                });
        },
        formatDate(d) {
            if (!d) return '-';
            return new Date(d).toLocaleString();
        },
    },
};
</script>
