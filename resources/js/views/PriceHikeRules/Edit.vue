<template>
  <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" size="lg" scrollable no-close-on-backdrop no-fade static>
    <div slot="modal-footer">
      <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading || validationError">
        {{ __('save') }}
        <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
      </b-button>
      <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
    </div>
    <form ref="my-form" @submit.prevent="saveRecord">

        <div v-if="validationError" class="alert alert-light-danger color-danger alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-exclamation-triangle"></i>  {{ __('error') }}</strong>
             {{ validationError }}
            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"
            ></button>
        </div>

      <div class="row">
        <label><span class="text-danger text-xs">*</span> {{__('required_fields')}}</label>
        <div class="divider mt-0"><div class="divider-text">Price Hike Rule Form</div></div>
        
        <div class="form-group col-md-6">
          <label>Minimum Price (₹)<i class="text-danger">*</i></label>
          <input type="number" min="0" step="0.01" class="form-control" v-model="min_price" placeholder="Enter minimum price" @input="validateForm" />
        </div>
        
        <div class="form-group col-md-6">
          <label>Maximum Price (₹)<i class="text-danger">*</i></label>
          <input type="number" min="0" step="0.01" class="form-control" v-model="max_price" placeholder="Enter maximum price" @input="validateForm" />
        </div>

        <div class="form-group col-md-6">
          <label>Hike Amount (₹)<i class="text-danger">*</i></label>
          <input type="number" min="0" step="0.01" class="form-control" v-model="hike_amount" placeholder="Enter hike amount" />
        </div>

        <div class="form-group col-md-6">
          <label>Sort Order</label>
          <input type="number" min="0" step="1" class="form-control" v-model="sort_order" placeholder="Enter sort order (lower = higher priority)" />
          <small class="text-muted">Rules are evaluated in order. Lower numbers are checked first.</small>
        </div>

        <div class="form-group col-md-6">
          <label>Status</label>
          <div class="col-md-9 text-left mt-1">
            <b-form-radio-group
              v-model="is_enabled"
              :options="[
                            { text: ' Disabled', 'value': 0 },
                            { text: ' Enabled', 'value': 1 },
                        ]"
              buttons
              button-variant="outline-primary"
            ></b-form-radio-group>
          </div>
        </div>

        <div class="form-group col-md-6">
          <label>Apply To</label>
          <div class="col-md-9 text-left mt-1">
            <b-form-radio-group
              v-model="apply_to_grocery"
              :options="[
                            { text: ' Non-Grocery Products', 'value': 0 },
                            { text: ' Grocery Products', 'value': 1 },
                        ]"
              buttons
              button-variant="outline-primary"
            ></b-form-radio-group>
          </div>
          <small class="text-muted">Select whether this rule applies to grocery products or non-grocery products</small>
        </div>

        <div class="form-group col-md-12">
          <div class="alert alert-info">
            <strong>Note:</strong> This rule will add the hike amount to products whose discounted_price falls between min_price and max_price. 
            The final price will never exceed the main product price.
          </div>
        </div>

      </div>
      <button ref="dummy_submit" class="d-none" type="submit">submit</button>
    </form>
  </b-modal>
</template>
<script>
export default {
  props: ["record"],
  data: function () {
    return {
      id: "",
      min_price: "",
      max_price: "",
      hike_amount: "",
      is_enabled: 1,
      apply_to_grocery: 1,
      sort_order: 0,
      isLoading: false,
      validationError: "",
    };
  },
  computed: {
    modal_title: function () {
      return this.id ? "Edit Price Hike Rule" : "Add Price Hike Rule";
    },
  },
  watch: {
    record: {
      immediate: true,
      deep: true,
      handler(newVal) {
        if (newVal) {
          this.id = newVal.id;
          this.min_price = newVal.min_price;
          this.max_price = newVal.max_price;
          this.hike_amount = newVal.hike_amount;
          this.is_enabled = newVal.is_enabled;
          this.apply_to_grocery = newVal.apply_to_grocery;
          this.sort_order = newVal.sort_order || 0;
        } else {
          // Reset form when no record
          this.id = "";
          this.min_price = "";
          this.max_price = "";
          this.hike_amount = "";
          this.is_enabled = 1;
          this.apply_to_grocery = 1;
          this.sort_order = 0;
        }
      }
    }
  },
  mounted: function () {
    // Show modal when component is mounted
    this.$nextTick(() => {
      if (this.$refs["my-modal"]) {
        this.$refs["my-modal"].show();
      }
    });
  },
  methods: {
    showModal() {
      this.$nextTick(() => {
        if (this.$refs["my-modal"]) {
          this.$refs["my-modal"].show();
        }
      });
    },
    validateForm() {
      this.validationError = "";
      if (parseFloat(this.max_price) < parseFloat(this.min_price)) {
        this.validationError = "Maximum price must be greater than or equal to minimum price";
        return false;
      }
      return true;
    },
    saveRecord: function () {
      if (!this.validateForm()) {
        return;
      }

      if (!this.min_price || !this.max_price || !this.hike_amount) {
        this.showMessage("error", "Please fill all required fields");
        return;
      }

      this.isLoading = true;
      let postData = {
        min_price: this.min_price,
        max_price: this.max_price,
        hike_amount: this.hike_amount,
        is_enabled: this.is_enabled,
        apply_to_grocery: this.apply_to_grocery,
        sort_order: this.sort_order || 0,
      };

      let url = this.$apiUrl + "/price_hike_rules/save";
      if (this.id) {
        url = this.$apiUrl + "/price_hike_rules/update/" + this.id;
      }

      axios
        .post(url, postData)
        .then((response) => {
          this.isLoading = false;
          let data = response.data;
          if (data.status === 1) {
            this.showMessage("success", data.message);
            this.$eventBus.$emit("PriceHikeRuleSaved", data.message);
            this.hideModal();
          } else {
            this.showMessage("error", data.message);
          }
        })
        .catch((error) => {
          this.isLoading = false;
          if (error.response && error.response.data && error.response.data.message) {
            this.showMessage("error", error.response.data.message);
          } else {
            this.showMessage("error", "Something went wrong");
          }
        });
    },
    hideModal: function () {
      this.$refs["my-modal"].hide();
      this.$emit("modalClose");
    },
  },
};
</script>
