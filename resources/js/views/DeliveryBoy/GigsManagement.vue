<template>
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-briefcase mr-2"></i>
              Delivery Boy Gigs Management
            </h3>
            <div class="card-tools">
              <button class="btn btn-primary btn-sm" @click="showCreateModal = true">
                <i class="fas fa-plus"></i> Create Gig
              </button>
              <button class="btn btn-success btn-sm" @click="showBulkCreateModal = true">
                <i class="fas fa-calendar-plus"></i> Bulk Create
              </button>
            </div>
          </div>
          <div class="card-body">
            <!-- Filters -->
            <div class="row mb-3">
              <div class="col-md-3">
                <select v-model="filters.city_id" class="form-control" @change="loadGigs">
                  <option value="">All Cities</option>
                  <option v-for="city in cities" :key="city.id" :value="city.id">
                    {{ city.name }}
                  </option>
                </select>
              </div>
              <div class="col-md-2">
                <select v-model="filters.gig_type" class="form-control" @change="loadGigs">
                  <option value="">All Types</option>
                  <option value="breakfast">Breakfast</option>
                  <option value="lunch">Lunch</option>
                  <option value="dinner">Dinner</option>
                  <option value="late_night">Late Night</option>
                </select>
              </div>
              <div class="col-md-2">
                <select v-model="filters.status" class="form-control" @change="loadGigs">
                  <option value="">All Status</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>
              <div class="col-md-2">
                <div class="form-check">
                  <input type="checkbox" v-model="filters.is_featured" class="form-check-input" @change="loadGigs">
                  <label class="form-check-label">Featured Only</label>
                </div>
              </div>
              <div class="col-md-1">
                <button class="btn btn-secondary" @click="clearFilters">
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
              <div class="col-md-3">
                <div class="info-box">
                  <span class="info-box-icon bg-info">
                    <i class="fas fa-briefcase"></i>
                  </span>
                  <div class="info-box-content">
                    <span class="info-box-text">Total Gigs</span>
                    <span class="info-box-number">{{ statistics.total_gigs || 0 }}</span>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="info-box">
                  <span class="info-box-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                  </span>
                  <div class="info-box-content">
                    <span class="info-box-text">Active Gigs</span>
                    <span class="info-box-number">{{ statistics.active_gigs || 0 }}</span>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="info-box">
                  <span class="info-box-icon bg-warning">
                    <i class="fas fa-bookmark"></i>
                  </span>
                  <div class="info-box-content">
                    <span class="info-box-text">Total Bookings</span>
                    <span class="info-box-number">{{ statistics.total_bookings || 0 }}</span>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="info-box">
                  <span class="info-box-icon bg-primary">
                    <i class="fas fa-rupee-sign"></i>
                  </span>
                  <div class="info-box-content">
                    <span class="info-box-text">Total Earnings</span>
                    <span class="info-box-number">₹{{ statistics.total_earnings || 0 }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gigs Table -->
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>City</th>
                    <th>Availability</th>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Rate Range</th>
                    <th>Capacity</th>
                    <th>Bookings</th>
                    <th>Status</th>
                    <th>Featured</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="gig in gigs.data" :key="gig.id">
                    <td>{{ gig.id }}</td>
                    <td>{{ gig.city ? gig.city.name : 'All Cities' }}</td>
                    <td>Any Date</td>
                    <td>{{ gig.start_time }} - {{ gig.end_time }}</td>
                    <td>
                      <span :class="getGigTypeBadgeClass(gig.gig_type)">
                        <i :class="getGigTypeIcon(gig.gig_type)"></i>
                        {{ gig.gig_type }}
                      </span>
                    </td>
                    <td>{{ gig.rate_display }}</td>
                    <td>{{ gig.max_delivery_boys }}</td>
                    <td>
                      <span class="badge badge-info">{{ gig.current_bookings }}</span>
                      <small class="text-muted">({{ gig.booking_percentage }}%)</small>
                    </td>
                    <td>
                      <span :class="getStatusBadgeClass(gig.status)">
                        {{ gig.status }}
                      </span>
                    </td>
                    <td>
                      <span v-if="gig.is_featured" class="badge badge-warning">
                        <i class="fas fa-star"></i> Featured
                      </span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <div class="btn-group">
                        <button class="btn btn-info btn-sm" @click="editGig(gig)">
                          <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-success btn-sm" @click="viewBookings(gig)">
                          <i class="fas fa-users"></i>
                        </button>
                        <button v-if="gig.status !== 'completed'" 
                                class="btn btn-danger btn-sm" 
                                @click="deleteGig(gig.id)">
                          <i class="fas fa-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between">
              <div>
                <p class="text-muted">
                  Showing {{ gigs.from || 0 }} to {{ gigs.to || 0 }} of {{ gigs.total || 0 }} entries
                </p>
              </div>
              <nav>
                <ul class="pagination">
                  <li class="page-item" :class="{ disabled: !gigs.prev_page_url }">
                    <a class="page-link" href="#" @click.prevent="loadGigs(gigs.current_page - 1)">Previous</a>
                  </li>
                  <li class="page-item" :class="{ active: page === gigs.current_page }" 
                      v-for="page in getPageNumbers()" :key="page">
                    <a class="page-link" href="#" @click.prevent="loadGigs(page)">{{ page }}</a>
                  </li>
                  <li class="page-item" :class="{ disabled: !gigs.next_page_url }">
                    <a class="page-link" href="#" @click.prevent="loadGigs(gigs.current_page + 1)">Next</a>
                  </li>
                </ul>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Create Gig Modal -->
    <div class="modal fade" :class="{ show: showCreateModal }" v-if="showCreateModal">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h4 class="modal-title">Create New Gig</h4>
            <button type="button" class="close" @click="showCreateModal = false">
              <span>&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info">
              <i class="fas fa-info-circle"></i>
              <strong>Note:</strong> Gigs are created without specific dates. Delivery boys can book these gigs for any date they prefer.
            </div>
            <form @submit.prevent="createGig">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>City</label>
                    <select v-model="gigForm.city_id" class="form-control">
                      <option value="">All Cities</option>
                      <option v-for="city in cities" :key="city.id" :value="city.id">
                        {{ city.name }}
                      </option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Start Time *</label>
                    <input type="time" v-model="gigForm.start_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>End Time *</label>
                    <input type="time" v-model="gigForm.end_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Gig Type *</label>
                    <select v-model="gigForm.gig_type" class="form-control" required @change="setDefaultTimes">
                      <option value="breakfast">Breakfast Gigs</option>
                      <option value="lunch">Lunch Gigs</option>
                      <option value="dinner">Dinner Gigs</option>
                      <option value="late_night">Late Night Gigs</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Min Rate *</label>
                    <input type="number" v-model="gigForm.min_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Max Rate *</label>
                    <input type="number" v-model="gigForm.max_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Bonus Rate</label>
                    <input type="number" v-model="gigForm.bonus_rate" class="form-control" step="0.01" min="0">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Max Delivery Boys *</label>
                    <input type="number" v-model="gigForm.max_delivery_boys" class="form-control" min="1" max="100" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <div class="form-check mt-4">
                      <input type="checkbox" v-model="gigForm.is_featured" class="form-check-input">
                      <label class="form-check-label">Featured Gig</label>
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Description</label>
                    <textarea v-model="gigForm.description" class="form-control" rows="3"></textarea>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Requirements</label>
                    <textarea v-model="gigForm.requirements" class="form-control" rows="3"></textarea>
                  </div>
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showCreateModal = false">Cancel</button>
            <button type="button" class="btn btn-primary" @click="createGig">Create Gig</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Bulk Create Modal -->
    <div class="modal fade" :class="{ show: showBulkCreateModal }" v-if="showBulkCreateModal">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h4 class="modal-title">Bulk Create Gigs</h4>
            <button type="button" class="close" @click="showBulkCreateModal = false">
              <span>&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info">
              <i class="fas fa-info-circle"></i>
              <strong>Note:</strong> Bulk create will generate multiple gig slots without specific dates. Delivery boys can book these for any date.
            </div>
            <form @submit.prevent="bulkCreateGigs">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>City</label>
                    <select v-model="bulkForm.city_id" class="form-control">
                      <option value="">All Cities</option>
                      <option v-for="city in cities" :key="city.id" :value="city.id">
                        {{ city.name }}
                      </option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Exclude Days</label>
                    <select v-model="bulkForm.exclude_days" class="form-control" multiple>
                      <option value="0">Sunday</option>
                      <option value="1">Monday</option>
                      <option value="2">Tuesday</option>
                      <option value="3">Wednesday</option>
                      <option value="4">Thursday</option>
                      <option value="5">Friday</option>
                      <option value="6">Saturday</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Gig Type *</label>
                    <select v-model="bulkForm.gig_type" class="form-control" required>
                      <option value="breakfast">Breakfast</option>
                      <option value="lunch">Lunch</option>
                      <option value="dinner">Dinner</option>
                      <option value="late_night">Late Night</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Start Time *</label>
                    <input type="time" v-model="bulkForm.start_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>End Time *</label>
                    <input type="time" v-model="bulkForm.end_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Max Delivery Boys *</label>
                    <input type="number" v-model="bulkForm.max_delivery_boys" class="form-control" min="1" max="100" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Min Rate *</label>
                    <input type="number" v-model="bulkForm.min_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Max Rate *</label>
                    <input type="number" v-model="bulkForm.max_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Bonus Rate</label>
                    <input type="number" v-model="bulkForm.bonus_rate" class="form-control" step="0.01" min="0">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Description</label>
                    <textarea v-model="bulkForm.description" class="form-control" rows="3"></textarea>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Requirements</label>
                    <textarea v-model="bulkForm.requirements" class="form-control" rows="3"></textarea>
                  </div>
                </div>
              </div>
              <div class="form-group">
                <div class="form-check">
                  <input type="checkbox" v-model="bulkForm.is_featured" class="form-check-input">
                  <label class="form-check-label">Make Featured Gigs</label>
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showBulkCreateModal = false">Cancel</button>
            <button type="button" class="btn btn-primary" @click="bulkCreateGigs">Create Gigs</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Gig Modal -->
    <div class="modal fade" :class="{ show: showEditModal }" v-if="showEditModal">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h4 class="modal-title">Edit Gig</h4>
            <button type="button" class="close" @click="showEditModal = false">
              <span>&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info">
              <i class="fas fa-info-circle"></i>
              <strong>Note:</strong> Editing gig details. Changes will affect future bookings.
            </div>
            <form @submit.prevent="updateGig">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>City</label>
                    <select v-model="editForm.city_id" class="form-control">
                      <option value="">All Cities</option>
                      <option v-for="city in cities" :key="city.id" :value="city.id">
                        {{ city.name }}
                      </option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Status</label>
                    <select v-model="editForm.status" class="form-control">
                      <option value="active">Active</option>
                      <option value="inactive">Inactive</option>
                      <option value="completed">Completed</option>
                      <option value="cancelled">Cancelled</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Start Time *</label>
                    <input type="time" v-model="editForm.start_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>End Time *</label>
                    <input type="time" v-model="editForm.end_time" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Gig Type *</label>
                    <select v-model="editForm.gig_type" class="form-control" required>
                      <option value="breakfast">Breakfast</option>
                      <option value="lunch">Lunch</option>
                      <option value="dinner">Dinner</option>
                      <option value="late_night">Late Night</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Min Rate *</label>
                    <input type="number" v-model="editForm.min_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Max Rate *</label>
                    <input type="number" v-model="editForm.max_rate" class="form-control" step="0.01" min="0" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Bonus Rate</label>
                    <input type="number" v-model="editForm.bonus_rate" class="form-control" step="0.01" min="0">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Max Delivery Boys *</label>
                    <input type="number" v-model="editForm.max_delivery_boys" class="form-control" min="1" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <div class="form-check mt-4">
                      <input type="checkbox" v-model="editForm.is_featured" class="form-check-input">
                      <label class="form-check-label">Featured Gig</label>
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Description</label>
                    <textarea v-model="editForm.description" class="form-control" rows="3"></textarea>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Requirements</label>
                    <textarea v-model="editForm.requirements" class="form-control" rows="3"></textarea>
                  </div>
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showEditModal = false">Cancel</button>
            <button type="button" class="btn btn-primary" @click="updateGig">Update Gig</button>
          </div>
        </div>
      </div>
    </div>

    <!-- View Bookings Modal -->
    <div class="modal fade" :class="{ show: showViewModal }" v-if="showViewModal">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h4 class="modal-title">Gig Bookings - {{ selectedGig && selectedGig.gig_type }} ({{ selectedGig && selectedGig.start_time }} - {{ selectedGig && selectedGig.end_time }})</h4>
            <button type="button" class="close" @click="showViewModal = false">
              <span>&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div v-if="gigBookings.length === 0" class="text-center py-4">
              <i class="fas fa-users fa-3x text-muted mb-3"></i>
              <p class="text-muted">No bookings for this gig yet</p>
            </div>
            <div v-else>
              <div class="table-responsive">
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th>Booking ID</th>
                      <th>Delivery Boy</th>
                      <th>Booking Date</th>
                      <th>Status</th>
                      <th>Earned Amount</th>
                      <th>Booked At</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="booking in gigBookings" :key="booking.id">
                      <td>{{ booking.id }}</td>
                      <td>{{ (booking.delivery_boy && booking.delivery_boy.name) || 'Unknown' }}</td>
                      <td>{{ formatDate(booking.booking_date) }}</td>
                      <td>
                        <span :class="getBookingStatusBadgeClass(booking.status)">
                          {{ booking.status }}
                        </span>
                      </td>
                      <td>₹{{ booking.earned_amount || '0.00' }}</td>
                      <td>{{ formatDateTime(booking.booked_at) }}</td>
                      <td>
                        <div class="btn-group">
                          <button v-if="booking.status === 'booked'" 
                                  class="btn btn-primary btn-sm" 
                                  @click="completeBooking(booking.id)">
                            <i class="fas fa-check-circle"></i> Complete
                          </button>
                          <button v-if="booking.status === 'booked'" 
                                  class="btn btn-warning btn-sm" 
                                  @click="cancelBooking(booking.id)">
                            <i class="fas fa-times"></i> Cancel
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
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
  name: 'GigsManagement',
  data() {
    return {
      gigs: {
        data: [],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
        from: 0,
        to: 0,
        prev_page_url: null,
        next_page_url: null
      },
      cities: [],
      statistics: {
        total_gigs: 0,
        active_gigs: 0,
        completed_gigs: 0,
        total_bookings: 0,
        total_earnings: 0,
        total_bonus: 0
      },
      filters: {
        city_id: '',
        gig_type: '',
        status: '',
        is_featured: false
      },
      showCreateModal: false,
      showBulkCreateModal: false,
      showEditModal: false,
      showViewModal: false,
      selectedGig: null,
      gigBookings: [],
      gigForm: {
        city_id: '',
        start_time: '',
        end_time: '',
        gig_type: 'lunch',
        min_rate: 0,
        max_rate: 0,
        bonus_rate: 0,
        max_delivery_boys: 10,
        description: '',
        requirements: '',
        is_featured: false
      },
      bulkForm: {
        city_id: '',
        start_time: '',
        end_time: '',
        gig_type: 'lunch',
        min_rate: 0,
        max_rate: 0,
        bonus_rate: 0,
        max_delivery_boys: 10,
        description: '',
        requirements: '',
        is_featured: false,
        exclude_days: []
      },
      editForm: {
        id: null,
        city_id: '',
        start_time: '',
        end_time: '',
        gig_type: 'lunch',
        min_rate: 0,
        max_rate: 0,
        bonus_rate: 0,
        max_delivery_boys: 10,
        status: 'active',
        description: '',
        requirements: '',
        is_featured: false
      }
    }
  },
  mounted() {
    this.loadGigs();
    this.loadCities();
    this.loadStatistics();
  },
  methods: {
    async loadGigs(page = 1) {
      try {
        const params = new URLSearchParams({
          page: page,
          per_page: 50, // Show more records per page
        });
        
        // Only add filters that have values
        Object.keys(this.filters).forEach(key => {
          if (this.filters[key] !== '' && this.filters[key] !== false && this.filters[key] !== null) {
            params.append(key, this.filters[key]);
          }
        });
        
        const response = await axios.get(`/api/delivery_boy_gigs?${params}`);
        this.gigs = response.data.data;
      } catch (error) {
        this.$toast.error('Error loading gigs');
        console.error(error);
      }
    },
    
    async loadCities() {
      try {
        const response = await axios.get('/api/cities');
        this.cities = response.data.data;
        console.log('Cities loaded from API:', this.cities);
      } catch (error) {
        console.error('Error loading cities:', error);
      }
    },
    
    async loadStatistics() {
      try {
        const response = await axios.get('/api/delivery_boy_gigs/statistics');
        this.statistics = response.data.data;
      } catch (error) {
        console.error('Error loading statistics:', error);
      }
    },
    
    async createGig() {
      try {
        await axios.post('/api/delivery_boy_gigs', this.gigForm);
        this.$toast.success('Gig created successfully');
        this.showCreateModal = false;
        this.resetGigForm();
        this.loadGigs();
        this.loadStatistics();
      } catch (error) {
        this.$toast.error(error.response?.data?.message || 'Error creating gig');
      }
    },
    
    async bulkCreateGigs() {
      try {
        const response = await axios.post('/api/delivery_boy_gigs/bulk-create', this.bulkForm);
        this.$toast.success(`${response.data.data.created_gigs} gigs created successfully`);
        this.showBulkCreateModal = false;
        this.resetBulkForm();
        this.loadGigs();
        this.loadStatistics();
      } catch (error) {
        this.$toast.error(error.response?.data?.message || 'Error creating bulk gigs');
      }
    },
    
    async deleteGig(gigId) {
      if (confirm('Are you sure you want to delete this gig?')) {
        try {
          await axios.delete(`/api/delivery_boy_gigs/${gigId}`);
          this.$toast.success('Gig deleted successfully');
          this.loadGigs();
          this.loadStatistics();
        } catch (error) {
          this.$toast.error(error.response?.data?.message || 'Error deleting gig');
        }
      }
    },
    
    editGig(gig) {
      this.selectedGig = gig;
      this.editForm = {
        id: gig.id,
        city_id: gig.city_id || '',
        start_time: gig.start_time,
        end_time: gig.end_time,
        gig_type: gig.gig_type,
        min_rate: gig.min_rate,
        max_rate: gig.max_rate,
        bonus_rate: gig.bonus_rate,
        max_delivery_boys: gig.max_delivery_boys,
        status: gig.status,
        description: gig.description || '',
        requirements: gig.requirements || '',
        is_featured: gig.is_featured || false
      };
      this.showEditModal = true;
    },
    
    async updateGig() {
      try {
        await axios.put(`/api/delivery_boy_gigs/${this.editForm.id}`, this.editForm);
        this.$toast.success('Gig updated successfully');
        this.showEditModal = false;
        this.loadGigs();
        this.loadStatistics();
      } catch (error) {
        this.$toast.error(error.response?.data?.message || 'Error updating gig');
      }
    },
    
    async viewBookings(gig) {
      try {
        this.selectedGig = gig;
        const response = await axios.get(`/api/delivery_boy_gigs/${gig.id}/bookings`);
        this.gigBookings = response.data.data || [];
        this.showViewModal = true;
      } catch (error) {
        this.$toast.error(error.response?.data?.message || 'Error loading bookings');
      }
    },
    
    async completeBooking(bookingId) {
      try {
        await axios.post(`/api/delivery_boy_gig_bookings/${bookingId}/complete`);
        this.$toast.success('Booking completed successfully');
        this.viewBookings(this.selectedGig); // Refresh bookings
      } catch (error) {
        this.$toast.error(error.response?.data?.message || 'Error completing booking');
      }
    },
    
    async cancelBooking(bookingId) {
      if (confirm('Are you sure you want to cancel this booking?')) {
        try {
          await axios.post(`/api/delivery_boy_gig_bookings/${bookingId}/cancel`);
          this.$toast.success('Booking cancelled successfully');
          this.viewBookings(this.selectedGig); // Refresh bookings
        } catch (error) {
          this.$toast.error(error.response?.data?.message || 'Error cancelling booking');
        }
      }
    },
    
    getBookingStatusBadgeClass(status) {
      const classes = {
        'booked': 'badge badge-warning',
        'confirmed': 'badge badge-info',
        'completed': 'badge badge-success',
        'cancelled': 'badge badge-danger'
      };
      return classes[status] || 'badge badge-secondary';
    },
    
    formatDateTime(dateTime) {
      if (!dateTime) return '-';
      return new Date(dateTime).toLocaleString();
    },
    
    setDefaultTimes() {
      const defaultTimes = {
        breakfast: { start: '06:00', end: '11:00' },
        lunch: { start: '11:00', end: '15:00' },
        dinner: { start: '19:00', end: '00:00' },
        late_night: { start: '00:00', end: '06:00' }
      };
      
      if (defaultTimes[this.gigForm.gig_type]) {
        this.gigForm.start_time = defaultTimes[this.gigForm.gig_type].start;
        this.gigForm.end_time = defaultTimes[this.gigForm.gig_type].end;
      }
    },
    
    clearFilters() {
      this.filters = {
        city_id: '',
        gig_type: '',
        status: '',
        is_featured: false
      };
      this.loadGigs();
    },
    
    resetGigForm() {
      this.gigForm = {
        city_id: '',
        start_time: '',
        end_time: '',
        gig_type: 'lunch',
        min_rate: 0,
        max_rate: 0,
        bonus_rate: 0,
        max_delivery_boys: 10,
        description: '',
        requirements: '',
        is_featured: false
      };
    },
    
    resetBulkForm() {
      this.bulkForm = {
        city_id: '',
        start_time: '',
        end_time: '',
        gig_type: 'lunch',
        min_rate: 0,
        max_rate: 0,
        bonus_rate: 0,
        max_delivery_boys: 10,
        description: '',
        requirements: '',
        is_featured: false,
        exclude_days: []
      };
    },
    
    getGigTypeBadgeClass(gigType) {
      const classes = {
        breakfast: 'badge badge-warning',
        lunch: 'badge badge-success',
        dinner: 'badge badge-info',
        late_night: 'badge badge-dark'
      };
      return classes[gigType] || 'badge badge-secondary';
    },
    
    getGigTypeIcon(gigType) {
      const icons = {
        breakfast: 'fas fa-sun',
        lunch: 'fas fa-sun',
        dinner: 'fas fa-moon',
        late_night: 'fas fa-moon'
      };
      return icons[gigType] || 'fas fa-clock';
    },
    
    getStatusBadgeClass(status) {
      const classes = {
        active: 'badge badge-success',
        inactive: 'badge badge-secondary',
        completed: 'badge badge-primary',
        cancelled: 'badge badge-danger'
      };
      return classes[status] || 'badge badge-secondary';
    },
    
    formatDate(date) {
      return new Date(date).toLocaleDateString();
    },
    
    getPageNumbers() {
      const pages = [];
      const start = Math.max(1, this.gigs.current_page - 2);
      const end = Math.min(this.gigs.last_page, this.gigs.current_page + 2);
      
      for (let i = start; i <= end; i++) {
        pages.push(i);
      }
      return pages;
    }
  }
}
</script>

<style scoped>
.modal.show {
  display: block;
  background-color: rgba(0, 0, 0, 0.5);
}

.info-box {
  display: flex;
  align-items: center;
  padding: 0.5rem;
  border-radius: 0.25rem;
  background-color: #fff;
  border: 1px solid #dee2e6;
}

.info-box-icon {
  width: 60px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.25rem;
  margin-right: 1rem;
}

.info-box-content {
  flex: 1;
}

.info-box-text {
  display: block;
  font-size: 0.875rem;
  color: #6c757d;
}

.info-box-number {
  display: block;
  font-size: 1.5rem;
  font-weight: 600;
  color: #495057;
}
</style>
