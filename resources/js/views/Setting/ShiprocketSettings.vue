<template>
  <div class="shiprocket-settings">
    <div class="page-heading">
      <h3><i class="fas fa-rocket text-primary"></i> Shiprocket Settings</h3>
      <p class="text-muted">Configure Shiprocket integration and manage pickup locations</p>
    </div>

    <div class="page-content">
      <!-- Connection Status -->
      <div class="row mb-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5 class="card-title mb-0"><i class="fas fa-plug"></i> Connection Status</h5>
            </div>
            <div class="card-body">
              <div class="row align-items-center">
                <div class="col-md-8">
                  <div class="d-flex align-items-center">
                    <div class="me-3">
                      <div class="status-indicator" :class="connectionStatus.class"></div>
                    </div>
                    <div>
                      <h6 class="mb-1">{{ connectionStatus.title }}</h6>
                      <p class="text-muted mb-0">{{ connectionStatus.message }}</p>
                    </div>
                  </div>
                </div>
                <div class="col-md-4 text-end">
                  <button @click="testConnection" class="btn btn-outline-primary" :disabled="testingConnection">
                    <i class="fas fa-sync-alt" :class="{ 'fa-spin': testingConnection }"></i>
                    {{ testingConnection ? 'Testing...' : 'Test Connection' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Credentials Configuration -->
      <div class="row mb-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5 class="card-title mb-0"><i class="fas fa-key"></i> API Credentials</h5>
            </div>
            <div class="card-body">
                             <div class="row">
                 <div class="col-md-6">
                   <div class="form-group">
                     <label for="shiprocket_email">Email Address *</label>
                     <input type="email" id="shiprocket_email" v-model="credentials.shiprocket_email" @blur="saveCredentials" class="form-control" placeholder="Enter Shiprocket email" required />
                     <small class="text-muted">Your Shiprocket account email address</small>
                   </div>
                 </div>
                 <div class="col-md-6">
                   <div class="form-group">
                     <label for="shiprocket_password">Password *</label>
                     <div class="input-group">
                       <input :type="showPassword ? 'text' : 'password'" id="shiprocket_password" v-model="credentials.shiprocket_password" @blur="saveCredentials" class="form-control" placeholder="Enter Shiprocket password" required />
                       <button type="button" class="btn btn-outline-secondary" @click="showPassword = !showPassword">
                         <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                       </button>
                     </div>
                     <small class="text-muted">Your Shiprocket account password</small>
                   </div>
                 </div>
               </div>
               <div class="row mt-3">
                 <div class="col-12">
                   <div class="form-check">
                     <input type="checkbox" id="shiprocket_enabled" v-model="credentials.shiprocket" @change="saveCredentials" class="form-check-input" />
                     <label class="form-check-label" for="shiprocket_enabled">Enable Shiprocket Integration</label>
                   </div>
                 </div>
               </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pickup Locations Management -->
      <div class="row mb-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt"></i> Pickup Locations</h5>
              <button @click="showCreateModal = true" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New Location
              </button>
            </div>
            <div class="card-body">
              <!-- Loading State -->
              <div v-if="loadingLocations" class="text-center py-4">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2">Loading pickup locations...</p>
              </div>

              <!-- Error State -->
              <div v-else-if="locationError" class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> {{ locationError }}
              </div>

              <!-- Locations List -->
              <div v-else-if="pickupLocations.length > 0">
                <div class="table-responsive">
                  <table class="table table-hover">
                    <thead class="table-light">
                      <tr>
                        <th>Location Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>City</th>
                        <th>Status</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="location in pickupLocations" :key="location.id">
                        <td>
                          <strong>{{ location.pickup_location }}</strong>
                          <br><small class="text-muted">{{ location.tag || 'No tag' }}</small>
                        </td>
                        <td>{{ location.name }}</td>
                        <td>{{ location.phone }}</td>
                        <td>
                          <div>{{ location.address }}</div>
                          <small class="text-muted">{{ location.address_2 }}</small>
                        </td>
                        <td><span class="badge bg-primary">{{ location.city }}, {{ location.state }}</span></td>
                        <td>
                          <span class="badge" :class="getStatusBadgeClass(location.status)">
                            {{ getStatusText(location.status) }}
                          </span>
                        </td>
                        <td>
                          <div class="btn-group btn-group-sm">
                            <button @click="viewLocation(location)" class="btn btn-outline-info" title="View Details">
                              <i class="fas fa-eye"></i>
                            </button>
                            <button @click="editLocation(location)" class="btn btn-outline-warning" title="Edit">
                              <i class="fas fa-edit"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Empty State -->
              <div v-else class="text-center py-4">
                <i class="fas fa-map-marker-alt fa-3x text-muted mb-3"></i>
                <h5>No Pickup Locations Found</h5>
                <p class="text-muted">Create your first pickup location to start using Shiprocket</p>
                <button @click="showCreateModal = true" class="btn btn-primary">
                  <i class="fas fa-plus"></i> Create First Location
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Company Information -->
      <div class="row mb-4" v-if="companyInfo">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5 class="card-title mb-0"><i class="fas fa-building"></i> Company Information</h5>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <p><strong>Company Name:</strong> {{ companyInfo.company_name }}</p>
                  <p><strong>Can Add More Locations:</strong> 
                    <span class="badge" :class="companyInfo.allow_more === 'true' ? 'bg-success' : 'bg-warning'">
                      {{ companyInfo.allow_more === 'true' ? 'Yes' : 'No' }}
                    </span>
                  </p>
                </div>
                <div class="col-md-6">
                  <p><strong>Total Locations:</strong> {{ pickupLocations.length }}</p>
                  <p><strong>Primary Location:</strong> 
                    <span v-if="primaryLocation" class="badge bg-primary">{{ primaryLocation.pickup_location }}</span>
                    <span v-else class="text-muted">None set</span>
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

         <!-- Create/Edit Location Modal -->
     <div class="modal fade" id="locationModal" tabindex="-1" :class="{ 'show d-block': showCreateModal || showEditModal }" v-if="showCreateModal || showEditModal">
       <div class="modal-backdrop fade show" v-if="showCreateModal || showEditModal"></div>
       <div class="modal-dialog modal-lg modal-dialog-scrollable">
         <div class="modal-content">
           <div class="modal-header">
             <h5 class="modal-title">
               <i class="fas fa-map-marker-alt text-primary"></i>
               {{ showEditModal ? 'Edit Pickup Location' : 'Create New Pickup Location' }}
             </h5>
             <button type="button" class="btn-close" @click="closeModal"></button>
           </div>
           <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
             <form @submit.prevent="saveLocation">
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Pickup Location Name *</label>
                    <input v-model="locationForm.pickup_location" class="form-control" required />
                    <small class="text-muted">e.g., Office, Warehouse, Store</small>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Contact Person Name *</label>
                    <input v-model="locationForm.name" class="form-control" required />
                  </div>
                </div>
              </div>
              
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Phone Number *</label>
                    <input v-model="locationForm.phone" class="form-control" type="tel" required />
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input v-model="locationForm.email" class="form-control" type="email" />
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label">Address Line 1 *</label>
                <input v-model="locationForm.address" class="form-control" required />
              </div>

              <div class="mb-3">
                <label class="form-label">Address Line 2</label>
                <input v-model="locationForm.address_2" class="form-control" />
              </div>

              <div class="row">
                <div class="col-md-4">
                  <div class="mb-3">
                    <label class="form-label">City *</label>
                    <input v-model="locationForm.city" class="form-control" required />
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="mb-3">
                    <label class="form-label">State *</label>
                    <input v-model="locationForm.state" class="form-control" required />
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="mb-3">
                    <label class="form-label">Pincode *</label>
                    <input v-model="locationForm.pin_code" class="form-control" type="number" required />
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Country</label>
                    <input v-model="locationForm.country" class="form-control" value="India" />
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">GSTIN (Optional)</label>
                    <input v-model="locationForm.gstin" class="form-control" />
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Latitude</label>
                    <input v-model="locationForm.lat" class="form-control" type="number" step="0.000001" />
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">Longitude</label>
                    <input v-model="locationForm.long" class="form-control" type="number" step="0.000001" />
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label">Instructions (Optional)</label>
                <textarea v-model="locationForm.instruction" class="form-control" rows="3" placeholder="Any special instructions for pickup..."></textarea>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="closeModal">Cancel</button>
            <button type="button" class="btn btn-primary" @click="saveLocation" :disabled="savingLocation">
              <i class="fas fa-save"></i>
              {{ savingLocation ? 'Saving...' : (showEditModal ? 'Update Location' : 'Create Location') }}
            </button>
          </div>
        </div>
      </div>
    </div>

         <!-- View Location Modal -->
     <div class="modal fade" id="viewLocationModal" tabindex="-1" :class="{ 'show d-block': showViewModal }" v-if="showViewModal">
       <div class="modal-backdrop fade show" v-if="showViewModal"></div>
       <div class="modal-dialog modal-lg modal-dialog-scrollable">
         <div class="modal-content">
           <div class="modal-header">
             <h5 class="modal-title"><i class="fas fa-eye text-info"></i> Location Details</h5>
             <button type="button" class="btn-close" @click="showViewModal = false"></button>
           </div>
           <div class="modal-body" v-if="selectedLocation" style="max-height: 70vh; overflow-y: auto;">
            <div class="row">
              <div class="col-md-6">
                <h6>Basic Information</h6>
                <table class="table table-sm">
                  <tr><td><strong>Location Name:</strong></td><td>{{ selectedLocation.pickup_location }}</td></tr>
                  <tr><td><strong>Contact Person:</strong></td><td>{{ selectedLocation.name }}</td></tr>
                  <tr><td><strong>Phone:</strong></td><td>{{ selectedLocation.phone }}</td></tr>
                  <tr><td><strong>Email:</strong></td><td>{{ selectedLocation.email || 'Not provided' }}</td></tr>
                  <tr><td><strong>Tag:</strong></td><td>{{ selectedLocation.tag || 'No tag' }}</td></tr>
                </table>
              </div>
              <div class="col-md-6">
                <h6>Address Information</h6>
                <table class="table table-sm">
                  <tr><td><strong>Address:</strong></td><td>{{ selectedLocation.address }}</td></tr>
                  <tr><td><strong>Address 2:</strong></td><td>{{ selectedLocation.address_2 || 'Not provided' }}</td></tr>
                  <tr><td><strong>City:</strong></td><td>{{ selectedLocation.city }}</td></tr>
                  <tr><td><strong>State:</strong></td><td>{{ selectedLocation.state }}</td></tr>
                  <tr><td><strong>Pincode:</strong></td><td>{{ selectedLocation.pin_code }}</td></tr>
                </table>
              </div>
            </div>
            <div class="row mt-3">
              <div class="col-12">
                <h6>Additional Information</h6>
                <table class="table table-sm">
                  <tr>
                    <td><strong>Status:</strong></td>
                    <td><span class="badge" :class="getStatusBadgeClass(selectedLocation.status)">{{ getStatusText(selectedLocation.status) }}</span></td>
                  </tr>
                  <tr>
                    <td><strong>Primary Location:</strong></td>
                    <td><span class="badge" :class="selectedLocation.is_primary_location ? 'bg-success' : 'bg-secondary'">{{ selectedLocation.is_primary_location ? 'Yes' : 'No' }}</span></td>
                  </tr>
                  <tr>
                    <td><strong>Phone Verified:</strong></td>
                    <td><span class="badge" :class="selectedLocation.phone_verified ? 'bg-success' : 'bg-warning'">{{ selectedLocation.phone_verified ? 'Yes' : 'No' }}</span></td>
                  </tr>
                  <tr v-if="selectedLocation.instruction">
                    <td><strong>Instructions:</strong></td>
                    <td>{{ selectedLocation.instruction }}</td>
                  </tr>
                </table>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showViewModal = false">Close</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'ShiprocketSettings',
  data() {
    return {
      connectionStatus: {
        title: 'Checking connection...',
        message: 'Verifying Shiprocket API connection',
        class: 'status-checking'
      },
      testingConnection: false,
      credentials: {
        shiprocket_email: '',
        shiprocket_password: '',
        shiprocket: false
      },
      showPassword: false,
      savingCredentials: false,
      pickupLocations: [],
      companyInfo: null,
      loadingLocations: false,
      locationError: null,
      showCreateModal: false,
      showEditModal: false,
      showViewModal: false,
      selectedLocation: null,
      savingLocation: false,
      locationForm: {
        pickup_location: '',
        name: '',
        phone: '',
        email: '',
        address: '',
        address_2: '',
        city: '',
        state: '',
        country: 'India',
        pin_code: '',
        gstin: '',
        lat: '',
        long: '',
        instruction: ''
      }
    }
  },
  computed: {
    primaryLocation() {
      return this.pickupLocations.find(location => location.is_primary_location === 1)
    }
  },
  async mounted() {
    await this.loadCredentials()
    await this.checkConnectionStatus()
    await this.loadPickupLocations()
  },
  methods: {
    async loadCredentials() {
      try {
        const response = await axios.get(`${this.$apiUrl}/settings/shiprocket`)
        if (response.data.status === 1) {
          this.credentials = response.data.data
        }
      } catch (error) {
        console.error('Error loading credentials:', error)
      }
    },
    async saveCredentials() {
      try {
        this.savingCredentials = true
        const response = await axios.post(`${this.$apiUrl}/settings/shiprocket`, this.credentials)
        if (response.data.status === 1) {
          this.$swal.fire('Success', 'Shiprocket credentials saved successfully!', 'success')
          await this.checkConnectionStatus()
        } else {
          throw new Error(response.data.message || 'Failed to save credentials')
        }
      } catch (error) {
        this.$swal.fire('Error', error.message || 'Failed to save credentials', 'error')
      } finally {
        this.savingCredentials = false
      }
    },
    async testConnection() {
      try {
        this.testingConnection = true
        const response = await axios.get(`${this.$apiUrl}/shiprocket/test-connection`)
        if (response.data.status === 1) {
          this.connectionStatus = {
            title: 'Connected',
            message: 'Successfully connected to Shiprocket API',
            class: 'status-connected'
          }
          this.$swal.fire('Success', 'Successfully connected to Shiprocket!', 'success')
        } else {
          throw new Error(response.data.message || 'Connection failed')
        }
      } catch (error) {
        this.connectionStatus = {
          title: 'Connection Failed',
          message: error.message || 'Failed to connect to Shiprocket API',
          class: 'status-failed'
        }
        this.$swal.fire('Error', error.message || 'Connection test failed', 'error')
      } finally {
        this.testingConnection = false
      }
    },
    async checkConnectionStatus() {
      try {
        const response = await axios.get(`${this.$apiUrl}/shiprocket/test-connection`)
        if (response.data.status === 1) {
          this.connectionStatus = {
            title: 'Connected',
            message: 'Successfully connected to Shiprocket API',
            class: 'status-connected'
          }
        } else {
          this.connectionStatus = {
            title: 'Not Connected',
            message: 'Unable to connect to Shiprocket API',
            class: 'status-failed'
          }
        }
      } catch (error) {
        this.connectionStatus = {
          title: 'Not Connected',
          message: 'Unable to connect to Shiprocket API',
          class: 'status-failed'
        }
      }
    },
    async loadPickupLocations() {
      try {
        this.loadingLocations = true
        this.locationError = null
        const response = await axios.get(`${this.$apiUrl}/shiprocket/pickup-locations`)
        if (response.data.status === 1) {
          this.pickupLocations = response.data.data.data || []
          this.companyInfo = {
            company_name: response.data.data.company_name || '',
            allow_more: response.data.data.allow_more || false
          }
        } else {
          throw new Error(response.data.message || 'Failed to load pickup locations')
        }
      } catch (error) {
        this.locationError = error.message || 'Failed to load pickup locations'
      } finally {
        this.loadingLocations = false
      }
    },
    async saveLocation() {
      try {
        this.savingLocation = true
        if (!this.locationForm.pickup_location || !this.locationForm.name || !this.locationForm.phone || !this.locationForm.address || !this.locationForm.city || !this.locationForm.state || !this.locationForm.pin_code) {
          this.$swal.fire('Validation Error', 'Please fill all required fields', 'warning')
          return
        }
        const phone = this.locationForm.phone.toString().replace(/\D/g, '')
        if (phone.length < 10) {
          this.$swal.fire('Validation Error', 'Please enter a valid 10-digit phone number', 'warning')
          return
        }
        this.locationForm.phone = phone.slice(-10)
        const response = await axios.post(`${this.$apiUrl}/shiprocket/create-pickup-location`, this.locationForm)
        if (response.data.status === 1) {
          this.$swal.fire('Success', this.showEditModal ? 'Location updated successfully!' : 'Location created successfully!', 'success')
          this.closeModal()
          await this.loadPickupLocations()
        } else {
          throw new Error(response.data.message || 'Failed to save location')
        }
      } catch (error) {
        this.$swal.fire('Error', error.message || 'Failed to save location', 'error')
      } finally {
        this.savingLocation = false
      }
    },
    viewLocation(location) {
      this.selectedLocation = location
      this.showViewModal = true
    },
    editLocation(location) {
      this.locationForm = { ...location }
      this.showEditModal = true
    },
    closeModal() {
      this.showCreateModal = false
      this.showEditModal = false
      this.showViewModal = false
      this.selectedLocation = null
      this.resetLocationForm()
    },
    resetLocationForm() {
      this.locationForm = {
        pickup_location: '',
        name: '',
        phone: '',
        email: '',
        address: '',
        address_2: '',
        city: '',
        state: '',
        country: 'India',
        pin_code: '',
        gstin: '',
        lat: '',
        long: '',
        instruction: ''
      }
    },
    getStatusBadgeClass(status) {
      switch (status) {
        case 1: return 'bg-success'
        case 2: return 'bg-success' // Status 2 is actually Active in Shiprocket
        case 3: return 'bg-danger'
        default: return 'bg-secondary'
      }
    },
    getStatusText(status) {
      switch (status) {
        case 1: return 'Active'
        case 2: return 'Active' // Status 2 is actually Active in Shiprocket
        case 3: return 'Inactive'
        default: return 'Unknown'
      }
    }
  }
}
</script>

<style scoped>
.shiprocket-settings { max-width: 1200px; margin: 0 auto; }
.status-indicator { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
.status-connected { background-color: #28a745; box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2); }
.status-failed { background-color: #dc3545; box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.2); }
.status-checking { background-color: #ffc107; box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.2); animation: pulse 2s infinite; }
@keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); } 100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); } }
.table th { font-size: 0.875rem; font-weight: 600; }
.table td { font-size: 0.875rem; vertical-align: middle; }
.btn-group-sm .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
.modal.show { background-color: rgba(0, 0, 0, 0.5); }
</style>
