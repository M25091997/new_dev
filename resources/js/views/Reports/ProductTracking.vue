<template>
  <div>
    <div class="page-heading">
      <h3>{{ __('product_tracking_report') }}</h3>
    </div>
    <div class="page-content">
      <section class="row">
        <div class="row">
          <!-- Filter Section -->
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h4 class="card-title">{{ __('filter_options') }}</h4>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label class="form-label">{{ __('filter_by') }}</label>
                                             <select v-model="filter" @change="onFilterChange" class="form-control form-select">
                         <option v-for="option in filterOptions" :key="option.value" :value="option.value" :selected="filter === option.value">
                           {{ option.label }}
                         </option>
                       </select>
                    </div>
                  </div>
                  <div class="col-md-3" v-if="filter === 'custom'">
                    <div class="form-group">
                      <label class="form-label">{{ __('start_date') }}</label>
                      <input type="date" v-model="startDate" class="form-control" />
                    </div>
                  </div>
                  <div class="col-md-3" v-if="filter === 'custom'">
                    <div class="form-group">
                      <label class="form-label">{{ __('end_date') }}</label>
                      <input type="date" v-model="endDate" class="form-control" />
                    </div>
                  </div>
                  <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary" @click="loadReport" :disabled="loading">
                      <i class="fa fa-search"></i> {{ __('search') }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Summary Cards -->
          <div class="col-12 col-lg-7 col-md-6 dashboard-counter">
            <div class="row">
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row d-flex flex-column justify-content-center">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big blue">
                          <i class="fa fa-cubes"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ summary.total_products || 0 }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('total_products') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big green">
                          <i class="fa fa-calendar-day"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ summary.today_products || 0 }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('today') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big sky">
                          <i class="fa fa-calendar-minus"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ summary.yesterday_products || 0 }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('yesterday') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big orange">
                          <i class="fa fa-calendar-week"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ summary.this_week_products || 0 }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('this_week') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big lightgreen">
                          <i class="fa fa-calendar-alt"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ summary.this_month_products || 0 }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('this_month') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-6 col-lg-3 col-md-3 col-sm-6">
                <div class="card">
                  <div class="card-body px-3 py-4-5">
                    <div class="row">
                      <div class="col-md-12 d-flex justify-content-center align-items-center">
                        <div class="stats-icon-big purple">
                          <i class="fa fa-users"></i>
                        </div>
                      </div>
                      <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                        <h3 class="font-extrabold mb-0">{{ users.length }}</h3>
                        <h5 class="text-muted font-semibold">{{ __('active_users') }}</h5>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Users Table -->
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h4 class="card-title">{{ __('user_product_summary') }}</h4>
                <small class="text-muted">{{ __('showing_users_with_products') }}</small>
              </div>
              <div class="card-body">
                <!-- Loading State -->
                <div v-if="loading" class="text-center py-4">
                  <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">{{ __('loading_data') }}</span>
                  </div>
                  <p class="mt-2">{{ __('loading_data') }}</p>
                </div>

                <!-- No Data State -->
                <div v-else-if="users.length === 0" class="text-center py-4">
                  <i class="fa fa-users fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted">{{ __('no_users_found') }}</h5>
                  <p class="text-muted">{{ __('no_products_added_by_users') }}</p>
                </div>

                <!-- Data Table -->
                <div v-else class="table-responsive">
                  <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                      <tr>
                        <th>{{ __('user') }}</th>
                        <th class="text-center">{{ __('total_products') }}</th>
                        <th class="text-center">{{ __('today') }}</th>
                        <th class="text-center">{{ __('yesterday') }}</th>
                        <th class="text-center">{{ __('last_week') }}</th>
                        <th class="text-center">{{ __('last_month') }}</th>
                        <th class="text-center">{{ __('actions') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="user in users" :key="user.added_by">
                        <td>
                          <div class="user-info">
                            <strong>{{ user.username || __('unknown_user') }}</strong>
                            <br>
                            <small class="text-muted">{{ user.email || __('no_email') }}</small>
                          </div>
                        </td>
                                                 <td class="text-center">
                           <span>{{ user.total_products || 0 }}</span>
                         </td>
                         <td class="text-center">
                           <span v-if="(user.today_products || 0) > 0">
                             {{ user.today_products }}
                           </span>
                           <span v-else>0</span>
                         </td>
                         <td class="text-center">
                           <span v-if="(user.yesterday_products || 0) > 0">
                             {{ user.yesterday_products }}
                           </span>
                           <span v-else>0</span>
                         </td>
                         <td class="text-center">
                           <span v-if="(user.last_week_products || 0) > 0">
                             {{ user.last_week_products }}
                           </span>
                           <span v-else>0</span>
                         </td>
                         <td class="text-center">
                           <span v-if="(user.last_month_products || 0) > 0">
                             {{ user.last_month_products }}
                           </span>
                           <span v-else>0</span>
                         </td>
                        <td class="text-center">
                          <button class="btn btn-info btn-sm" @click="viewUserDetails(user)" :disabled="!user.added_by">
                            <i class="fa fa-eye"></i> {{ __('view_details') }}
                          </button>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- User Details Modal -->
    <div class="modal fade" :class="{ show: showUserModal }" :style="{ display: showUserModal ? 'block' : 'none' }" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ selectedUser ? `${selectedUser.username} - ${__('product_details')}` : __('user_product_details') }}</h5>
            <button type="button" class="close" @click="showUserModal = false">
              <span>&times;</span>
            </button>
          </div>
          <div class="modal-body" v-if="selectedUser">
            <div class="row mb-3">
              <div class="col-md-6">
                <strong>{{ __('username') }}:</strong> {{ selectedUser.username }}
              </div>
              <div class="col-md-6">
                <strong>{{ __('email') }}:</strong> {{ selectedUser.email }}
              </div>
            </div>

            <!-- Loading Products -->
            <div v-if="loadingProducts" class="text-center py-4">
              <div class="spinner-border text-primary" role="status">
                <span class="sr-only">{{ __('loading_products') }}</span>
              </div>
              <p class="mt-2">{{ __('loading_products') }}</p>
            </div>

            <!-- No Products -->
            <div v-else-if="userProducts.length === 0" class="text-center py-4">
              <i class="fa fa-shopping-basket fa-2x text-muted mb-3"></i>
              <h6 class="text-muted">{{ __('no_products_found') }}</h6>
              <p class="text-muted">{{ __('no_products_for_this_user') }}</p>
            </div>

            <!-- User Products Table -->
            <div v-else class="table-responsive">
              <table class="table table-bordered table-hover">
                <thead class="thead-light">
                  <tr>
                    <th>{{ __('product_name') }}</th>
                    <th>{{ __('category') }}</th>
                    <th>{{ __('brand') }}</th>
                    <th>{{ __('status') }}</th>
                    <th>{{ __('added_date') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="product in userProducts" :key="product.id">
                    <td><strong>{{ product.name }}</strong></td>
                    <td>
                      <span v-if="product.category">{{ product.category.name }}</span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <span v-if="product.brand">{{ product.brand.name }}</span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <span>
                        {{ product.status ? __('active') : __('inactive') }}
                      </span>
                    </td>
                    <td>{{ formatDate(product.created_at) }}</td>
                  </tr>
                </tbody>
              </table>
              
              <!-- Pagination Controls -->
              <div v-if="totalProducts > perPage" class="d-flex justify-content-between align-items-center mt-3">
                <div class="d-flex align-items-center">
                  <div class="pagination-info me-3">
                    <small class="text-muted">
                      {{ __('showing') }} {{ (currentPage - 1) * perPage + 1 }} - {{ Math.min(currentPage * perPage, totalProducts) }} {{ __('of') }} {{ totalProducts }} {{ __('products') }}
                    </small>
                  </div>
                  <div class="per-page-selector">
                    <small class="text-muted me-2">{{ __('per_page') }}:</small>
                    <select v-model="perPage" @change="onPerPageChange" class="form-select form-select-sm" style="width: auto;">
                      <option v-for="option in perPageOptions" :key="option" :value="option">{{ option }}</option>
                    </select>
                  </div>
                </div>
                <nav aria-label="Product pagination">
                  <ul class="pagination pagination-sm mb-0">
                    <!-- Previous Page -->
                    <li class="page-item" :class="{ disabled: currentPage === 1 }">
                      <button class="page-link" @click="loadUserProducts(currentPage - 1)" :disabled="currentPage === 1">
                        <i class="fa fa-chevron-left"></i>
                      </button>
                    </li>
                    
                    <!-- Page Numbers -->
                    <li v-for="page in getPageNumbers()" :key="page" class="page-item" :class="{ active: page === currentPage }">
                      <button v-if="page !== '...'" class="page-link" @click="loadUserProducts(page)">{{ page }}</button>
                      <span v-else class="page-link">{{ page }}</span>
                    </li>
                    
                    <!-- Next Page -->
                    <li class="page-item" :class="{ disabled: currentPage === lastPage }">
                      <button class="page-link" @click="loadUserProducts(currentPage + 1)" :disabled="currentPage === lastPage">
                        <i class="fa fa-chevron-right"></i>
                      </button>
                    </li>
                  </ul>
                </nav>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showUserModal = false">
              {{ __('close') }}
            </button>
          </div>
        </div>
      </div>
    </div>
    <div v-if="showUserModal" class="modal-backdrop fade show"></div>
  </div>
</template>

<script>
import axios from 'axios'

export default {
  name: 'ProductTracking',
  data() {
    return {
      loading: false,
      loadingProducts: false,
      filter: 'all',
      startDate: '',
      endDate: '',
      users: [],
      summary: {},
      showUserModal: false,
      selectedUser: null,
      userProducts: [],
      // Pagination properties
      currentPage: 1,
      perPage: 50,
      totalProducts: 0,
      lastPage: 1,
      perPageOptions: [25, 50, 100, 200],
      filterOptions: [
        { value: 'all', label: this.__('all_time') },
        { value: 'daily', label: this.__('today') },
        { value: 'yesterday', label: this.__('yesterday') },
        { value: 'weekly', label: this.__('this_week') },
        { value: 'monthly', label: this.__('this_month') },
        { value: 'custom', label: this.__('custom_range') }
      ]
    }
  },
  mounted() {
    this.loadReport()
  },
  methods: {
    async loadReport() {
      this.loading = true
      try {
        const params = {
          filter: this.filter
        }

        if (this.filter === 'custom' && this.startDate && this.endDate) {
          params.start_date = this.startDate
          params.end_date = this.endDate
        }

        const response = await axios.get('/api/product_tracking', { params })
        
        if (response.data.status) {
          this.users = response.data.data.users || []
          this.summary = response.data.data.summary || {}
        } else {
          this.$toast.error(response.data.message)
        }
      } catch (error) {
        console.error('Error loading report:', error)
        this.$toast.error(this.__('error_loading_report'))
      } finally {
        this.loading = false
      }
    },

    async viewUserDetails(user) {
      this.selectedUser = user
      this.showUserModal = true
      this.currentPage = 1 // Reset to first page when opening modal
      this.loadUserProducts(1)
    },

    async loadUserProducts(page = 1) {
      if (!this.selectedUser) return
      
      this.loadingProducts = true
      this.currentPage = page

      try {
        const params = {
          user_id: this.selectedUser.added_by,
          filter: this.filter,
          page: this.currentPage,
          per_page: this.perPage
        }

        if (this.filter === 'custom' && this.startDate && this.endDate) {
          params.start_date = this.startDate
          params.end_date = this.endDate
        }

        const response = await axios.get('/api/product_tracking/user_details', { params })
        
        if (response.data.status) {
          const productsData = response.data.data.products
          this.userProducts = productsData.data || []
          this.totalProducts = productsData.total || 0
          this.lastPage = productsData.last_page || 1
          this.currentPage = productsData.current_page || 1
        } else {
          this.$toast.error(response.data.message)
        }
      } catch (error) {
        console.error('Error loading user products:', error)
        this.$toast.error(this.__('error_loading_user_details'))
      } finally {
        this.loadingProducts = false
      }
    },

    onFilterChange() {
       // The filter is already updated via v-model
       if (this.filter !== 'custom') {
         this.startDate = ''
         this.endDate = ''
       }
       // Automatically reload the report when filter changes
       this.loadReport()
     },

    formatDate(date) {
      if (!date) return '-'
      try {
        const dateObj = new Date(date)
        if (isNaN(dateObj.getTime())) return '-'
        return dateObj.toLocaleDateString()
      } catch (error) {
        return '-'
      }
    },

    getPageNumbers() {
      const pageNumbers = [];
      const startPage = Math.max(1, this.currentPage - 2);
      const endPage = Math.min(this.lastPage, this.currentPage + 2);

      if (startPage > 1) {
        pageNumbers.push(1);
        if (startPage > 2) {
          pageNumbers.push('...');
        }
      }
      for (let i = startPage; i <= endPage; i++) {
        pageNumbers.push(i);
      }
      if (endPage < this.lastPage) {
        if (endPage < this.lastPage - 1) {
          pageNumbers.push('...');
        }
        pageNumbers.push(this.lastPage);
      }
      return pageNumbers;
    },

    onPerPageChange() {
      this.currentPage = 1; // Reset to first page when changing per page
      this.loadUserProducts(1);
    }
  }
}
</script>

<style scoped>
.page-heading {
  margin-bottom: 2rem;
}

.page-heading h3 {
  font-weight: bold;
  color: #333;
}

.stats-icon-big {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 24px;
}

.stats-icon-big.blue {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.stats-icon-big.green {
  background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
}

.stats-icon-big.sky {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.stats-icon-big.orange {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.stats-icon-big.lightgreen {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.stats-icon-big.purple {
  background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
}

.card {
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: transform 0.2s;
  margin-bottom: 1rem;
}

.card:hover {
  transform: translateY(-2px);
}

.card-body {
  padding: 1.5rem;
}

.font-extrabold {
  font-weight: 800;
}

.font-semibold {
  font-weight: 600;
}

.user-info {
  min-width: 150px;
}


.table th {
  background-color: #f8f9fa;
  border-color: #dee2e6;
  font-weight: 600;
}

.table td {
  vertical-align: middle;
}

.modal.show {
  display: block;
}

.modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1040;
}

@media (max-width: 768px) {
  .stats-icon-big {
    width: 50px;
    height: 50px;
    font-size: 20px;
  }
  
  .card-body {
    padding: 1rem;
  }
  
  .font-extrabold {
    font-size: 1.5rem;
  }
}

/* Pagination Styles */
.pagination-sm .page-link {
  padding: 0.25rem 0.5rem;
  font-size: 0.875rem;
  line-height: 1.5;
}

.per-page-selector {
  display: flex;
  align-items: center;
}

.per-page-selector .form-select-sm {
  padding: 0.25rem 0.5rem;
  font-size: 0.875rem;
  line-height: 1.5;
  border-radius: 0.2rem;
}

@media (max-width: 576px) {
  .pagination-info {
    font-size: 0.75rem;
  }
  
  .per-page-selector {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .per-page-selector .form-select-sm {
    margin-top: 0.25rem;
  }
}
</style> 