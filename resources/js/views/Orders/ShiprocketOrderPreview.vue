<template>
  <div class="shiprocket-order-preview">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title">
          <i class="fas fa-rocket text-primary"></i>
          Shiprocket Order Preview
        </h4>
        <p class="text-muted">Review and verify order details before creating Shiprocket order</p>
      </div>
      
      <div class="card-body">
        <!-- Loading State -->
        <div v-if="loading" class="text-center py-4">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-2">Loading order details...</p>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="alert alert-danger">
          <i class="fas fa-exclamation-triangle"></i>
          {{ error }}
        </div>

                 <!-- Order Preview -->
         <div v-else>
           <!-- Quick Summary -->
           <div class="row mb-4">
             <div class="col-12">
               <div class="alert alert-info">
                 <div class="row">
                   <div class="col-md-3">
                     <strong>Order ID:</strong> {{ orderData.order_id }}
                   </div>
                   <div class="col-md-3">
                     <strong>Customer:</strong> {{ orderData.billing_customer_name }}
                   </div>
                   <div class="col-md-3">
                     <strong>Total Items:</strong> {{ orderData.order_items ? orderData.order_items.length : 0 }}
                   </div>
                   <div class="col-md-3">
                     <strong>Final Total:</strong> ₹{{ calculateFinalTotal() }}
                   </div>
                 </div>
               </div>
             </div>
           </div>

           <!-- Order Summary -->
           <div class="row mb-4">
            <div class="col-md-6">
              <h5 class="text-primary">Order Information</h5>
              <table class="table table-sm">
                <tr>
                  <td><strong>Order ID:</strong></td>
                  <td>{{ orderData.order_id }}</td>
                </tr>
                <tr>
                  <td><strong>Order Date:</strong></td>
                  <td>{{ orderData.order_date }}</td>
                </tr>
                <tr>
                  <td><strong>Payment Method:</strong></td>
                  <td>
                    <select v-model="orderData.payment_method" class="form-select form-select-sm">
                      <option value="Prepaid">Prepaid</option>
                      <option value="COD">Cash on Delivery (COD)</option>
                    </select>
                  </td>
                </tr>
                                 <tr>
                   <td><strong>Pickup Location:</strong></td>
                   <td>
                     <div v-if="pickupLocations.length > 0">
                       <select v-model="orderData.pickup_location" class="form-select form-select-sm">
                         <option v-for="location in pickupLocations" :key="location.id" :value="location.pickup_location">
                           {{ location.pickup_location }} - {{ location.name }} ({{ location.city }}, {{ location.state }})
                         </option>
                       </select>
                       <small class="text-muted">
                         Company: {{ companyName }} | Can add more locations: {{ allowMoreLocations }}
                       </small>
                     </div>
                                           <div v-else class="alert alert-warning py-2">
                        <i class="fas fa-exclamation-triangle"></i>
                        No pickup locations found. Please create one in Shiprocket Settings first.
                      </div>
                      <router-link to="/shiprocket_settings" class="btn btn-sm btn-primary mt-2 text-dark">
                        <i class="fas fa-cog"></i>
                        Go to Shiprocket Settings
                      </router-link>
                   </td>
                 </tr>
              </table>
            </div>
            
            <div class="col-md-6">
              <h5 class="text-primary">Customer Information</h5>
              <table class="table table-sm">
                <tr>
                  <td><strong>Name:</strong></td>
                  <td>
                    <input v-model="orderData.billing_customer_name" class="form-control form-control-sm" />
                  </td>
                </tr>
                <tr>
                  <td><strong>Email:</strong></td>
                  <td>
                    <input v-model="orderData.billing_email" class="form-control form-control-sm" />
                  </td>
                </tr>
                <tr>
                  <td><strong>Phone:</strong></td>
                  <td>
                    <input v-model="orderData.billing_phone" class="form-control form-control-sm" />
                  </td>
                </tr>
              </table>
            </div>
          </div>

          <!-- Address Information -->
          <div class="row mb-4">
            <div class="col-12">
              <h5 class="text-primary">Shipping Address</h5>
              <div class="row">
                <div class="col-md-6">
                  <label class="form-label">Address Line 1</label>
                  <input v-model="orderData.billing_address" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Address Line 2</label>
                  <input v-model="orderData.billing_address_2" class="form-control" />
                </div>
              </div>
              <div class="row mt-2">
                <div class="col-md-4">
                  <label class="form-label">City</label>
                  <input v-model="orderData.billing_city" class="form-control" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">State</label>
                  <input v-model="orderData.billing_state" class="form-control" />
                </div>
                                                   <div class="col-md-4">
                    <label class="form-label">Pincode</label>
                    <div class="input-group">
                      <input v-model="orderData.billing_pincode" class="form-control" type="number" />
                      <button @click="getLocationFromOrderCoordinates" class="btn btn-outline-info" type="button" :disabled="loadingLocation" title="Get location from order coordinates">
                        <i class="fas fa-crosshairs"></i>
                        Get Location
                      </button>
                    </div>
                  </div>
              </div>
              <div class="row mt-2">
                <div class="col-12">
                  <div class="form-check">
                    <input v-model="orderData.shipping_is_billing" class="form-check-input" type="checkbox" id="sameAsBilling" />
                    <label class="form-check-label" for="sameAsBilling">
                       Shipping address same as billing address
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Order Items -->
          <div class="row mb-4">
            <div class="col-12">
              <h5 class="text-primary">Order Items</h5>
              <div class="table-responsive">
                <table class="table table-bordered">
                  <thead class="table-light">
                    <tr>
                      <th>Product Name</th>
                      <th>SKU</th>
                      <th>Quantity</th>
                      <th>Price</th>
                      <th>Discount</th>
                      <th>Tax</th>
                      <th>Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(item, index) in orderData.order_items" :key="index">
                      <td>
                        <input v-model="item.name" class="form-control form-control-sm" />
                      </td>
                      <td>
                        <input v-model="item.sku" class="form-control form-control-sm" />
                      </td>
                      <td>
                        <input v-model.number="item.units" class="form-control form-control-sm" type="number" />
                      </td>
                      <td>
                        <input v-model.number="item.selling_price" class="form-control form-control-sm" type="number" step="0.01" />
                      </td>
                      <td>
                        <input v-model.number="item.discount" class="form-control form-control-sm" type="number" step="0.01" />
                      </td>
                      <td>
                        <input v-model.number="item.tax" class="form-control form-control-sm" type="number" step="0.01" />
                      </td>
                      <td class="text-end">
                        ₹{{ ((item.selling_price - item.discount) * item.units + item.tax).toFixed(2) }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Package Details -->
          <div class="row mb-4">
            <div class="col-md-6">
              <h5 class="text-primary">Package Details</h5>
              <div class="row">
                <div class="col-md-6">
                  <label class="form-label">Length (cm)</label>
                  <input v-model.number="orderData.length" class="form-control" type="number" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Breadth (cm)</label>
                  <input v-model.number="orderData.breadth" class="form-control" type="number" />
                </div>
              </div>
              <div class="row mt-2">
                <div class="col-md-6">
                  <label class="form-label">Height (cm)</label>
                  <input v-model.number="orderData.height" class="form-control" type="number" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Weight (kg)</label>
                  <input v-model.number="orderData.weight" class="form-control" type="number" step="0.1" />
                </div>
              </div>
            </div>
            
            <div class="col-md-6">
              <h5 class="text-primary">Cost Summary</h5>
              <table class="table table-sm">
                <tr>
                  <td>Sub Total:</td>
                  <td class="text-end">₹{{ orderData.sub_total }}</td>
                </tr>
                <tr>
                  <td>Shipping Charges:</td>
                  <td class="text-end">₹{{ orderData.shipping_charges }}</td>
                </tr>
                <tr>
                  <td>Total Discount:</td>
                  <td class="text-end">₹{{ orderData.total_discount }}</td>
                </tr>
                <tr class="table-active">
                  <td><strong>Final Total:</strong></td>
                  <td class="text-end"><strong>₹{{ calculateFinalTotal() }}</strong></td>
                </tr>
              </table>
            </div>
          </div>

                     <!-- Shipping Cost Estimation -->
           <div class="row mb-4" v-if="shippingRates.length > 0">
             <div class="col-12">
               <h5 class="text-primary">
                 <i class="fas fa-shipping-fast"></i>
                 Available Shipping Options ({{ shippingRates.length }} couriers found)
                 <span v-if="recommendedCourier" class="badge bg-success ms-2">
                   <i class="fas fa-star"></i> Recommended: {{ recommendedCourier }}
                 </span>
               </h5>
               <div class="row">
                 <div class="col-12">
                   <div class="row">
                     <div v-for="rate in shippingRates" :key="rate.id" class="col-md-6 col-lg-4 mb-3">
                       <div class="card h-100" :class="{ 'border-primary': selectedCourierId === rate.id }">
                         <div class="card-header d-flex justify-content-between align-items-center">
                           <h6 class="mb-0">{{ rate.courier_name }}</h6>
                           <span class="badge" :class="rate.is_surface ? 'bg-secondary' : 'bg-info'">
                             {{ rate.is_surface ? 'Surface' : 'Air' }}
                           </span>
                         </div>
                         <div class="card-body">
                           <div class="row mb-2">
                             <div class="col-6">
                               <strong>Cost:</strong>
                             </div>
                             <div class="col-6 text-end">
                               <span class="h5 text-primary mb-0">₹{{ rate.rate }}</span>
                             </div>
                           </div>
                           <div class="row mb-2">
                             <div class="col-6">
                               <strong>Delivery:</strong>
                             </div>
                             <div class="col-6 text-end">
                               <small>{{ rate.estimated_delivery_days }} days</small><br>
                               <small class="text-muted">{{ rate.etd }}</small>
                             </div>
                           </div>
                           <div class="row mb-2">
                             <div class="col-6">
                               <strong>Rating:</strong>
                             </div>
                             <div class="col-6 text-end">
                               <div class="d-flex align-items-center justify-content-end">
                                 <span class="text-warning me-1">
                                   <i class="fas fa-star"></i>
                                 </span>
                                 <span>{{ rate.rating }}/5</span>
                               </div>
                             </div>
                           </div>
                           <div class="row mb-3">
                             <div class="col-6">
                               <strong>Performance:</strong>
                             </div>
                             <div class="col-6 text-end">
                               <div class="progress" style="height: 6px;">
                                 <div class="progress-bar" :class="getPerformanceColor(rate.delivery_performance)" 
                                      :style="{ width: (rate.delivery_performance / 5 * 100) + '%' }"></div>
                               </div>
                               <small class="text-muted">{{ rate.delivery_performance }}/5</small>
                             </div>
                           </div>
                           <div class="row mb-2">
                             <div class="col-12">
                               <div class="d-flex justify-content-between">
                                 <small class="text-muted">
                                   <i class="fas fa-map-marker-alt"></i> {{ rate.city }}
                                 </small>
                                 <small class="text-muted">
                                   <i class="fas fa-clock"></i> {{ rate.cutoff_time }}
                                 </small>
                               </div>
                             </div>
                           </div>
                           <div class="row mb-2">
                             <div class="col-12">
                               <div class="d-flex justify-content-between">
                                 <small class="text-success" v-if="rate.realtime_tracking === 'Real Time'">
                                   <i class="fas fa-satellite-dish"></i> Real-time tracking
                                 </small>
                                 <small class="text-info" v-if="rate.pod_available === 'Instant'">
                                   <i class="fas fa-check-circle"></i> Instant POD
                                 </small>
                               </div>
                             </div>
                           </div>
                         </div>
                         <div class="card-footer p-2">
                           <button 
                             @click="selectShippingRate(rate)" 
                             class="btn btn-sm w-100"
                             :class="selectedCourierId === rate.id ? 'btn-primary' : 'btn-outline-primary'"
                           >
                             <i class="fas fa-check me-1" v-if="selectedCourierId === rate.id"></i>
                             {{ selectedCourierId === rate.id ? 'Selected' : 'Select This Option' }}
                           </button>
                         </div>
                       </div>
                     </div>
                   </div>
                 </div>
               </div>
               
               <!-- Selected Rate Summary -->
               <div v-if="selectedCourierId" class="mt-3">
                 <div class="alert alert-info">
                   <div class="row align-items-center">
                     <div class="col-md-8">
                       <strong>Selected Shipping:</strong> 
                       {{ getSelectedRate() && getSelectedRate().courier_name }} 
                       <span class="badge ms-2" :class="getSelectedRate() && getSelectedRate().is_surface ? 'bg-secondary' : 'bg-info'">
                         {{ getSelectedRate() && getSelectedRate().is_surface ? 'Surface' : 'Air' }}
                       </span>
                     </div>
                     <div class="col-md-4 text-end">
                       <strong>Cost: ₹{{ getSelectedRate() && getSelectedRate().rate }}</strong> | 
                       <strong>Delivery: {{ getSelectedRate() && getSelectedRate().estimated_delivery_days }} days</strong>
                     </div>
                   </div>
                 </div>
               </div>
             </div>
           </div>

                     

           <!-- Data Validation -->
           <div class="row mb-4" v-if="validationErrors.length > 0">
             <div class="col-12">
               <div class="alert alert-warning">
                 <h6><i class="fas fa-exclamation-triangle"></i> Data Validation Issues:</h6>
                 <ul class="mb-0">
                   <li v-for="error in validationErrors" :key="error">{{ error }}</li>
                 </ul>
               </div>
             </div>
           </div>

           <!-- Action Buttons -->
           <div class="row">
             <div class="col-12">
               <div class="d-flex justify-content-between">
                                 <div>
                   <button @click="calculateShippingRates" class="btn btn-info me-2" :disabled="calculatingRates">
                     <i class="fas fa-calculator"></i>
                     {{ calculatingRates ? 'Calculating...' : 'Calculate Shipping Rates' }}
                   </button>
                   <button @click="refreshData" class="btn btn-secondary me-2">
                     <i class="fas fa-sync-alt"></i>
                     Refresh Data
                   </button>
                 </div>
                <div>
                  <button @click="$emit('close')" class="btn btn-light me-2">
                    <i class="fas fa-times"></i>
                    Cancel
                  </button>
                  <button @click="createShiprocketOrder" class="btn btn-success" :disabled="creatingOrder">
                    <i class="fas fa-rocket"></i>
                    {{ creatingOrder ? 'Creating Order...' : 'Create Shiprocket Order' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
                 </div>
       </div>
     </div>
   </div>

   
 </template>

<script>
export default {
  name: 'ShiprocketOrderPreview',
  props: {
    orderId: {
      type: [Number, String],
      required: true
    }
  },
  data() {
    return {
      loading: true,
      error: null,
      creatingOrder: false,
      calculatingRates: false,
      orderData: {},
                   pickupLocations: [],
      companyName: '',
      allowMoreLocations: false,
      shippingRates: [],
      selectedCourierId: null,
      recommendedCourier: '',
      validationErrors: [],
      loadingLocation: false
    }
  },
  async mounted() {
    await this.loadOrderData()
  },
  watch: {
    orderData: {
      handler() {
        // Validate data in real-time
        this.validateOrderData()
      },
      deep: true
    },
    'orderData.shipping_is_billing': {
      handler(newVal) {
        if (newVal) {
          // Sync shipping address with billing address
          this.orderData.shipping_customer_name = this.orderData.billing_customer_name
          this.orderData.shipping_last_name = this.orderData.billing_last_name || 'Customer'
          this.orderData.shipping_address = this.orderData.billing_address
          this.orderData.shipping_address_2 = this.orderData.billing_address_2
          this.orderData.shipping_city = this.orderData.billing_city
          this.orderData.shipping_state = this.orderData.billing_state
          this.orderData.shipping_pincode = this.orderData.billing_pincode
          this.orderData.shipping_email = this.orderData.billing_email
          this.orderData.shipping_phone = this.orderData.billing_phone
        }
      },
      immediate: true
    }
  },
  methods: {
         async loadOrderData() {
       try {
         this.loading = true
         this.error = null

         // Load order details
         const orderResponse = await axios.get(`${this.$apiUrl}/orders/view/${this.orderId}`)
         console.log('Order API Response:', orderResponse.data)
         
         if (orderResponse.data.status === 1) {
           const order = orderResponse.data.data.order
           const orderItems = orderResponse.data.data.order_items
           console.log('Order Data:', order)
           console.log('Order Items:', orderItems)
           this.prepareOrderData(order, orderItems)

           // Load pickup locations
           await this.loadPickupLocations()

           // Get location from coordinates if available
           if (order.latitude && order.longitude) {
             await this.getLocationFromCoordinates(order.latitude, order.longitude)
           }
         } else {
           throw new Error('Failed to load order details')
         }

       } catch (error) {
         console.error('Error loading order data:', error)
         this.error = error.response?.data?.message || error.message || 'Failed to load order data'
       } finally {
         this.loading = false
       }
     },

         prepareOrderData(order, orderItems) {
        // Parse address
        const address = order.order_address || ''
        let pincode = '110001' // Default pincode
        
        if (address.match(/\b\d{6}\b/)) {
          const matches = address.match(/\b\d{6}\b/)
          if (matches) {
            pincode = matches[0]
          }
        }

        const cleanAddress = address.replace(/\b\d{6}\b/, '').trim()

        // Get coordinates from order
        const latitude = order.latitude || '28.7041' // Default to Delhi
        const longitude = order.longitude || '77.1025'

       // Prepare order items
       const items = orderItems.map(item => ({
         name: item.product_name || 'Product',
         sku: item.product_variant_id || 'SKU001',
         units: parseInt(item.quantity) || 1,
         selling_price: parseFloat(item.price) || 0,
         discount: parseFloat((item.price - item.discounted_price) || 0),
         tax: parseFloat(item.tax_amount || 0)
       }))

              this.orderData = {
          order_id: order.order_id,
          order_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
          pickup_location: 'Office',
          latitude: latitude,
          longitude: longitude,
         billing_customer_name: order.user_name || 'Customer',
         billing_last_name: 'Customer', // Fixed: Must be string, not empty
         billing_address: cleanAddress,
         billing_address_2: '',
         billing_city: 'City',
         billing_pincode: parseInt(pincode),
         billing_state: 'State',
         billing_country: 'India',
         billing_email: order.user_email || 'customer@example.com',
         billing_phone: order.user_mobile,
         billing_alternate_phone: order.user_mobile, // Fixed: Must be 10 digits number
         shipping_is_billing: true,
         shipping_customer_name: order.user_name || 'Customer',
         shipping_last_name: 'Customer', // Fixed: Must be string, not empty
         shipping_address: cleanAddress,
         shipping_address_2: '',
         shipping_city: 'City',
         shipping_pincode: parseInt(pincode),
         shipping_country: 'India',
         shipping_state: 'State',
         shipping_email: order.user_email || 'customer@example.com',
         shipping_phone: order.user_mobile,
         order_items: items,
         payment_method: 'Prepaid',
         shipping_charges: parseFloat(order.delivery_charge || 0),
         giftwrap_charges: 0,
         transaction_charges: 0,
         total_discount: parseFloat(order.promo_discount || 0),
         sub_total: parseFloat(order.total || 0),
         length: 10,
         breadth: 10,
         height: 10,
         weight: 0.5
       }
     },

    async loadPickupLocations() {
      try {
        const response = await axios.get(`${this.$apiUrl}/shiprocket/pickup-locations`)
        console.log('Pickup locations response:', response.data)
        
        if (response.data.status === 1) {
          // Backend returns: { data: { data: [...], company_name: "...", allow_more: "..." } }
          let locations = []
          
          if (response.data.data && response.data.data.data && Array.isArray(response.data.data.data)) {
            locations = response.data.data.data
          }
          
          console.log('Extracted pickup locations:', locations)
          this.pickupLocations = locations || []
          
          // Store company information
          if (response.data.data) {
            this.companyName = response.data.data.company_name || ''
            this.allowMoreLocations = response.data.data.allow_more === 'true' || response.data.data.allow_more === true
          }
          
          if (this.pickupLocations.length > 0) {
            this.orderData.pickup_location = this.pickupLocations[0].pickup_location
            console.log('Set pickup location to:', this.orderData.pickup_location)
          } else {
            console.log('No pickup locations found')
          }
        } else {
          console.error('Failed to load pickup locations:', response.data.message)
        }
      } catch (error) {
        console.error('Error loading pickup locations:', error)
      }
    },

    async calculateShippingRates() {
      try {
        this.calculatingRates = true
        
        const data = {
          pickup_pincode: this.orderData.billing_pincode.toString(),
          delivery_pincode: this.orderData.shipping_pincode.toString(),
          weight: this.orderData.weight,
          cod: this.orderData.payment_method === 'COD' ? 1 : 0
        }

                 const response = await axios.get(`${this.$apiUrl}/shiprocket/shipping-rates`, { params: data })
         if (response.data.status === 1) {
           // Extract courier companies from the nested structure
           this.shippingRates = response.data.data.data.available_courier_companies || []
           
           // Get recommended courier name
           const recommendedId = response.data.data.data.recommended_courier_company_id
           if (recommendedId) {
             const recommended = this.shippingRates.find(rate => rate.courier_company_id === recommendedId)
             this.recommendedCourier = recommended ? recommended.courier_name : ''
           }
           
           console.log('Shipping rates loaded:', this.shippingRates.length, 'couriers found')
           console.log('Recommended courier:', this.recommendedCourier)
         } else {
           this.$swal.fire('Error', response.data.message || 'Failed to calculate shipping rates', 'error')
         }
      } catch (error) {
        console.error('Error calculating shipping rates:', error)
        this.$swal.fire('Error', 'Failed to calculate shipping rates', 'error')
      } finally {
        this.calculatingRates = false
      }
    },

         selectShippingRate(rate) {
       this.selectedCourierId = rate.id
       this.orderData.shipping_charges = rate.rate
     },

     getSelectedRate() {
       return this.shippingRates.find(rate => rate.id === this.selectedCourierId)
     },

     getPerformanceColor(performance) {
       if (performance >= 4.5) return 'bg-success'
       if (performance >= 4.0) return 'bg-warning'
       if (performance >= 3.5) return 'bg-info'
       return 'bg-danger'
     },

    calculateFinalTotal() {
      const subtotal = this.orderData.sub_total || 0
      const shipping = this.orderData.shipping_charges || 0
      const discount = this.orderData.total_discount || 0
      return (subtotal + shipping - discount).toFixed(2)
    },

         async createShiprocketOrder() {
       try {
         this.creatingOrder = true

         // Validate order data
         if (!this.validateOrderData()) {
           this.$swal.fire('Validation Error', 'Please fix the validation issues before creating the order', 'warning')
           return
         }

         // Format and validate phone numbers
         this.formatPhoneNumbers()

         const response = await axios.post(`${this.$apiUrl}/shiprocket/create-order`, {
           order_id: this.orderId,
           order_data: this.orderData
         })

         if (response.data.status === 1) {
           this.$swal.fire({
             title: 'Success!',
             text: 'Shiprocket order created successfully!',
             icon: 'success',
             confirmButtonText: 'OK'
           })
           this.$emit('order-created', response.data.data)
           this.$emit('close')
         } else {
           throw new Error(response.data.message || 'Failed to create Shiprocket order')
         }

       } catch (error) {
         console.error('Error creating Shiprocket order:', error)
         this.$swal.fire('Error', error.message || 'Failed to create Shiprocket order', 'error')
       } finally {
         this.creatingOrder = false
       }
     },

     formatPhoneNumbers() {
       // Ensure phone numbers are 10 digits
       if (this.orderData.billing_phone) {
         const phone = this.orderData.billing_phone.toString().replace(/\D/g, '')
         if (phone.length >= 10) {
           this.orderData.billing_phone = phone.slice(-10)
         }
       }
       
       if (this.orderData.billing_alternate_phone) {
         const altPhone = this.orderData.billing_alternate_phone.toString().replace(/\D/g, '')
         if (altPhone.length >= 10) {
           this.orderData.billing_alternate_phone = altPhone.slice(-10)
         }
       }
       
       if (this.orderData.shipping_phone) {
         const shipPhone = this.orderData.shipping_phone.toString().replace(/\D/g, '')
         if (shipPhone.length >= 10) {
           this.orderData.shipping_phone = shipPhone.slice(-10)
         }
       }
     },

         async refreshData() {
       await this.loadOrderData()
     },

     validateOrderData() {
       this.validationErrors = []
       
       // Check required fields
       if (!this.orderData.billing_customer_name) {
         this.validationErrors.push('Customer name is required')
       }
       
       if (!this.orderData.billing_phone) {
         this.validationErrors.push('Customer phone is required')
       }
       
       if (!this.orderData.billing_address) {
         this.validationErrors.push('Shipping address is required')
       }
       
       if (!this.orderData.billing_pincode || this.orderData.billing_pincode.toString().length !== 6) {
         this.validationErrors.push('Valid 6-digit pincode is required')
       }
       
       if (!this.orderData.order_items || this.orderData.order_items.length === 0) {
         this.validationErrors.push('At least one order item is required')
       }
       
       // Check order items
       if (this.orderData.order_items) {
         this.orderData.order_items.forEach((item, index) => {
           if (!item.name) {
             this.validationErrors.push(`Item ${index + 1}: Product name is required`)
           }
           if (!item.units || item.units <= 0) {
             this.validationErrors.push(`Item ${index + 1}: Valid quantity is required`)
           }
           if (!item.selling_price || item.selling_price <= 0) {
             this.validationErrors.push(`Item ${index + 1}: Valid price is required`)
           }
         })
       }
       
            return this.validationErrors.length === 0
   },

   

     async getLocationFromOrderCoordinates() {
       try {
         // Get coordinates from the order data
         const latitude = this.orderData.latitude || '28.7041' // Default to Delhi
         const longitude = this.orderData.longitude || '77.1025'
         
         if (latitude && longitude) {
           await this.getLocationFromCoordinates(latitude, longitude)
           this.$swal.fire('Success', 'Location updated from order coordinates!', 'success')
         } else {
           this.$swal.fire('Info', 'No coordinates available in order data', 'info')
         }
       } catch (error) {
         console.error('Error getting location from order coordinates:', error)
         this.$swal.fire('Error', 'Failed to get location from order coordinates', 'error')
       }
     },

     async getLocationFromCoordinates(latitude, longitude) {
       try {
         this.loadingLocation = true
         
         // Use our backend API which handles Google Maps API and fallback
         const response = await axios.get(`${this.$apiUrl}/shiprocket/location-from-coordinates`, {
           params: { 
             latitude: latitude,
             longitude: longitude 
           }
         })

         if (response.data.status === 1) {
           const locationData = response.data.data
           
           // Update billing address
           this.orderData.billing_city = locationData.city || this.orderData.billing_city
           this.orderData.billing_state = locationData.state || this.orderData.billing_state
           this.orderData.billing_pincode = locationData.pincode || this.orderData.billing_pincode
           
           // Also update shipping address if it's the same
           if (this.orderData.shipping_is_billing) {
             this.orderData.shipping_city = locationData.city || this.orderData.shipping_city
             this.orderData.shipping_state = locationData.state || this.orderData.shipping_state
             this.orderData.shipping_pincode = locationData.pincode || this.orderData.shipping_pincode
           }
           
           console.log('Location found from coordinates:', locationData)
         } else {
           console.log('Could not find location from coordinates:', response.data.message)
         }
         
       } catch (error) {
         console.error('Error getting location from coordinates:', error)
               } finally {
          this.loadingLocation = false
        }
      },

      
   }
 }
</script>

<style scoped>
.shiprocket-order-preview {
  max-width: 1200px;
  margin: 0 auto;
}

.table th {
  font-size: 0.875rem;
  font-weight: 600;
}

.table td {
  font-size: 0.875rem;
  vertical-align: middle;
}

.form-control-sm {
  font-size: 0.875rem;
}

.btn-sm {
  font-size: 0.875rem;
}
</style>
