<template>
  <div>
    <div class="page-heading"> 
      <div class="row">
        <div class="col-12 col-md-6 order-md-1 order-last">
          <h3>Manage Price Hike Rules</h3>
        </div>
        <div class="col-12 col-md-6 order-md-2 order-first">
          <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
            <ol class="breadcrumb">
              <li class="breadcrumb-item">
                  <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
              </li>
              <li class="breadcrumb-item active" aria-current="page">Price Hike Rules</li>
            </ol>
          </nav>
        </div>
      </div>

      <div class="row">
        <div class="col-12 col-md-12 order-md-1 order-last">
          <div class="card">
            <div class="card-header">
              <h4>Price Hike Rules</h4>
              <span class="pull-right">
                <button class="btn btn-primary" @click="create_new=true">Add Price Hike Rule</button>
              </span>
            </div>

            <div class="card-body">
              <!-- Guide Section -->
              <div class="alert alert-info mb-4">
                <h5><i class="fa fa-info-circle"></i> How Price Hike Rules Work</h5>
                <hr>
                <div class="row">
                  <div class="col-md-6">
                    <h6><strong>What are Price Hike Rules?</strong></h6>
                    <p>Price hike rules automatically increase the displayed price for customers based on the product's discounted price range. This allows you to add a markup to products within specific price ranges.</p>
                    
                    <h6><strong>Key Features:</strong></h6>
                    <ul>
                      <li><strong>Price Range:</strong> Set minimum and maximum discounted_price range</li>
                      <li><strong>Hike Amount:</strong> Fixed amount to add to products in that range</li>
                      <li><strong>Product Type:</strong> Apply to Grocery or Non-Grocery products separately</li>
                      <li><strong>Enable/Disable:</strong> Toggle rules on or off without deleting</li>
                      <li><strong>Priority:</strong> Sort order determines which rule applies first</li>
                    </ul>
                  </div>
                  <div class="col-md-6">
                    <h6><strong>How It Works:</strong></h6>
                    <ol>
                      <li>Customer views a product with discounted_price = ₹520</li>
                      <li>System checks if any active rule matches (e.g., 300-600 range)</li>
                      <li>If matched, adds hike amount (e.g., +₹20) = ₹540</li>
                      <li>Final price never exceeds the main product price</li>
                      <li>Seller panel shows original prices (no hike applied)</li>
                    </ol>
                    
                    <h6><strong>Example:</strong></h6>
                    <div class="bg-light text-dark p-3 rounded">
                      <strong>Rule:</strong> Min ₹300, Max ₹600, Hike ₹20<br>
                      <strong>Product:</strong> discounted_price = ₹520, price = ₹600<br>
                      <strong>Customer sees:</strong> ₹540 (₹520 + ₹20)<br>
                      <strong>Seller sees:</strong> ₹520 (original price)
                    </div>
                  </div>
                </div>
                <hr>
                    <h6><strong>Sort Order (Priority) Explained:</strong></h6>
                    <div class="bg-light text-dark p-3 rounded mb-3">
                      <strong>Sort Order ka matlab:</strong> Jab ek product par multiple rules match kar sakti hain, to system pehle lower sort_order wali rule check karta hai.<br><br>
                      <strong>Example:</strong><br>
                      • Rule 1: sort_order = 1, Range ₹0-₹500, Hike ₹10<br>
                      • Rule 2: sort_order = 2, Range ₹300-₹600, Hike ₹20<br><br>
                      <strong>Product ka discounted_price = ₹400:</strong><br>
                      → System pehle Rule 1 check karega (sort_order = 1)<br>
                      → Rule 1 match → ₹10 add → Final price: ₹410<br>
                      → Rule 2 check nahi hogi kyunki pehli rule already apply ho chuki hai<br><br>
                      <strong>Tip:</strong> Agar aap chahte hain ki Rule 2 pehle check ho, to Rule 2 ka sort_order = 1 aur Rule 1 ka sort_order = 2 karein.
                    </div>
                    
                    <h6><strong>Best Practices:</strong></h6>
                <ul>
                  <li>Set non-overlapping price ranges to avoid conflicts</li>
                  <li>Use lower sort_order numbers for rules that should be checked first (1 = highest priority)</li>
                  <li>Test with enabled/disabled status before making permanent changes</li>
                  <li>Monitor customer-facing prices to ensure they don't exceed main prices</li>
                  <li>If price ranges overlap, sort_order decides which rule applies first</li>
                </ul>
              </div>
              
              <b-row class="mb-2">
                <b-col md="3" offset-md="8">
                    <h6 class="box-title">{{ __('search') }}</h6>
                  <b-form-input
                    id="filter-input"
                    v-model="filter"
                    type="search"
                    placeholder="Search"
                  ></b-form-input>
                </b-col>
                  <b-col md="1" class="text-center">
                      <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getRules()" >
                          <i class="fa fa-refresh" aria-hidden="true"></i>
                      </button>
                  </b-col>
              </b-row>
<template>
  <div class="table-responsive">
    <b-table
      :items="rules"
      :fields="fields"
      :current-page="currentPage"
      :per-page="perPage"
      :filter="filter"
      :filter-included-fields="filterOn"
      :sort-by.sync="sortBy"
      :sort-desc.sync="sortDesc"
      :sort-direction="sortDirection"
      :bordered="true"
      :busy="isLoading"
      stacked="md"
      show-empty
      small
    >

                  <template #table-busy>
                      <div class="text-center text-black my-2">
                          <b-spinner class="align-middle"></b-spinner>
                          <strong>{{ __('loading') }}...</strong>
                      </div>
                  </template>

                  <template #cell(min_price)="row">
                      {{ formatCurrency(row.item.min_price) }}
                  </template>

                  <template #cell(max_price)="row">
                      {{ formatCurrency(row.item.max_price) }}
                  </template>

                  <template #cell(hike_amount)="row">
                      {{ formatCurrency(row.item.hike_amount) }}
                  </template>

                  <template #cell(is_enabled)="row">
                      <label v-if="row.item.is_enabled === 1" class='badge bg-success'>Enabled</label>
                      <label v-else="row.item.is_enabled === 0" class='badge bg-danger'>Disabled</label>
                  </template>

                  <template #cell(apply_to_grocery)="row">
                      <label v-if="row.item.apply_to_grocery === 1" class='badge bg-info'>Grocery</label>
                      <label v-else="row.item.apply_to_grocery === 0" class='badge bg-secondary'>Non-Grocery</label>
                  </template>

                <template #cell(actions)="row">
                  <button class="btn btn-sm btn-success" @click="toggleStatus(row.item)" v-b-tooltip.hover :title="row.item.is_enabled ? 'Disable' : 'Enable'">
                    <i :class="row.item.is_enabled ? 'fa fa-toggle-on' : 'fa fa-toggle-off'"></i>
                  </button>
                  <button class="btn btn-sm btn-primary" @click="editRule(row.item)" v-b-tooltip.hover :title="__('edit')"><i class="fa fa-pencil-alt"></i></button>
                  <button class="btn btn-sm btn-danger" @click="deleteRule(row.index,row.item.id)" v-b-tooltip.hover :title="__('delete')"><i class="fa fa-trash"></i></button>
                </template>
              </b-table>
  </div>
</template>
              <b-row>
                <b-col md="2" class="my-1">
                  <b-form-group
                    :label="__('per_page')"
                    label-for="per-page-select"
                    label-align-sm="right"
                    label-size="sm"
                    class="mb-0"
                  >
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
      </div>
    </div>

    <!-- Add / Edit Modal -->
      <app-edit-record
          v-if="create_new || edit_record"
          :record="edit_record"
          :key="edit_record ? edit_record.id : 'new'"
          @modalClose="hideModal()"
      ></app-edit-record>

  </div>
</template>
<script>
import { VuejsDatatableFactory } from "vuejs-datatable";
import EditRecord from "./Edit.vue";

export default {
  components: {
    VuejsDatatableFactory,
    "app-edit-record": EditRecord,
  },
  data: function () {
    return {
      fields: [
        { key: "id", label: __("id"), sortable: true, sortDirection: "desc" },
        { key: "min_price", label: 'Min Price', sortable: true, class: "text-center" },
        { key: "max_price", label: 'Max Price', sortable: true, class: "text-center" },
        { key: "hike_amount", label: 'Hike Amount', sortable: true, class: "text-center" },
        { key: "is_enabled", label: 'Status', sortable: true, class: "text-center" },
        { key: "apply_to_grocery", label: 'Product Type', sortable: true, class: "text-center" },
        { key: "sort_order", label: 'Sort Order', sortable: true, class: "text-center" },
        { key: "actions", label: __('actions')},
      ],
      totalRows: 1,
      currentPage: 1,
      perPage: this.$perPage,
      pageOptions: this.$pageOptions,
      sortBy: "",
      sortDesc: false,
      sortDirection: "asc",
      filter: null,
      filterOn: [],
      page: 1,

      rules: [],
      isLoading: false,
      create_new: false,
      edit_record: null,
    };
  },
  computed: {
    sortOptions() {
      return this.fields
        .filter((f) => f.sortable)
        .map((f) => {
          return { text: f.label, value: f.key };
        });
    },
  },
  mounted() {
    this.totalRows = this.rules.length;
  },
    watch: {
        $route(to, from) {
            this.showCreateModal();
        }
    },
  created: function () {
    this.showCreateModal();
    this.$eventBus.$on("PriceHikeRuleSaved", (message) => {
      this.showMessage("success", message);
      this.getRules();
    });
    this.getRules();
  },
  methods: {
    getRules() {
      this.isLoading = true;
      axios.get(this.$apiUrl + "/price_hike_rules").then((response) => {
        this.isLoading = false;
        let data = response.data;
        this.rules = data.data;
        this.totalRows = this.rules.length;
      });
    },

    deleteRule(index, id) {
      this.$swal
        .fire({
          title: "Are you Sure?",
          text: "You want be able to revert this",
          confirmButtonText: "Yes, Sure",
          cancelButtonText: "Cancel",
          icon: "warning",
          showCancelButton: true,
          confirmButtonColor: "#37a279",
          cancelButtonColor: "#d33",
        })
        .then((result) => {
          if (result.value) {
            this.isLoading = true;
            axios
              .post(this.$apiUrl + "/price_hike_rules/delete/" + id)
              .then((response) => {
                this.isLoading = false;
                let data = response.data;
                this.rules.splice(index, 1);
                this.showMessage("success", data.message);
              });
          }
        });
    },

    toggleStatus(rule) {
      this.isLoading = true;
      axios.post(this.$apiUrl + "/price_hike_rules/toggle-status/" + rule.id)
        .then((response) => {
          this.isLoading = false;
          let data = response.data;
          rule.is_enabled = data.data.is_enabled;
          this.showMessage("success", data.message);
        });
    },

    formatCurrency(amount) {
      return '₹' + parseFloat(amount).toFixed(2);
    },

    editRule(rule) {
      this.edit_record = { ...rule }; // Create a copy of the rule object
      this.create_new = false;
    },

      showCreateModal(){
          let create = this.$route.params.create;
          if(create){
              this.create_new = true;
              this.edit_record = null;
          }
      },
      hideModal() {
          this.create_new = false
          this.edit_record = null
          if (this.$route.path !== '/price_hike_rules') {
              this.$router.push({path: '/price_hike_rules'});
          }
      },
  },
};
</script>
