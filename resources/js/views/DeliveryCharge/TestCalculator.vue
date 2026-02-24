<template>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{{ __('delivery_charge_test_calculator') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Test Form -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>{{ __('test_parameters') }}</h5>
                                    </div>
                                    <div class="card-body">
                                        <form @submit.prevent="calculateDeliveryCharge">
                                            <!-- Location -->
                                            <div class="form-group mb-3">
                                                <label>{{ __('delivery_location') }} <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input 
                                                        type="text" 
                                                        class="form-control" 
                                                        v-model="form.address" 
                                                        placeholder="Enter delivery address"
                                                        required
                                                    >
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-outline-secondary" 
                                                        @click="getCurrentLocation"
                                                    >
                                                        <i class="fas fa-location-arrow"></i>
                                                    </button>
                                                </div>
                                                <small class="form-text text-muted">
                                                    {{ __('or_enter_coordinates') }}: 
                                                    <input 
                                                        type="number" 
                                                        class="form-control-sm d-inline-block w-25" 
                                                        v-model="form.latitude" 
                                                        placeholder="Lat"
                                                        step="0.000001"
                                                    >, 
                                                    <input 
                                                        type="number" 
                                                        class="form-control-sm d-inline-block w-25" 
                                                        v-model="form.longitude" 
                                                        placeholder="Lng"
                                                        step="0.000001"
                                                    >
                                                </small>
                                            </div>

                                            <!-- Order Details -->
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>{{ __('order_amount') }} <span class="text-danger">*</span></label>
                                                        <input 
                                                            type="number" 
                                                            class="form-control" 
                                                            v-model="form.orderAmount" 
                                                            step="0.01" 
                                                            min="0" 
                                                            required
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>{{ __('seller_ids') }} <span class="text-danger">*</span></label>
                                                        <select class="form-control" v-model="form.sellerIds" multiple required>
                                                            <option v-for="seller in sellers" :key="seller.id" :value="seller.id">
                                                                {{ seller.name }}
                                                            </option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Additional Options -->
                                            <div class="row mb-3">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>{{ __('delivery_time') }}</label>
                                                        <input 
                                                            type="time" 
                                                            class="form-control" 
                                                            v-model="form.deliveryTime"
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>{{ __('weather_condition') }}</label>
                                                        <select class="form-control" v-model="form.weather">
                                                            <option value="">{{ __('select_weather') }}</option>
                                                            <option value="sunny">{{ __('sunny') }}</option>
                                                            <option value="rainy">{{ __('rainy') }}</option>
                                                            <option value="stormy">{{ __('stormy') }}</option>
                                                            <option value="snowy">{{ __('snowy') }}</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>{{ __('express_delivery') }}</label>
                                                        <div class="form-check mt-2">
                                                            <input 
                                                                type="checkbox" 
                                                                class="form-check-input" 
                                                                v-model="form.expressDelivery" 
                                                                id="expressDelivery"
                                                            >
                                                            <label class="form-check-label" for="expressDelivery">
                                                                {{ __('enable_express_delivery') }}
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Preset Scenarios -->
                                            <div class="form-group mb-3">
                                                <label>{{ __('preset_scenarios') }}</label>
                                                <div class="btn-group w-100" role="group">
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-outline-primary" 
                                                        @click="loadPreset('nearby')"
                                                    >
                                                        {{ __('nearby_delivery') }}
                                                    </button>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-outline-primary" 
                                                        @click="loadPreset('peak_hour')"
                                                    >
                                                        {{ __('peak_hour') }}
                                                    </button>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-outline-primary" 
                                                        @click="loadPreset('bad_weather')"
                                                    >
                                                        {{ __('bad_weather') }}
                                                    </button>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-outline-primary" 
                                                        @click="loadPreset('express')"
                                                    >
                                                        {{ __('express_delivery') }}
                                                    </button>
                                                </div>
                                            </div>

                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-calculator"></i> {{ __('calculate_delivery_charge') }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Results -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>{{ __('calculation_results') }}</h5>
                                    </div>
                                    <div class="card-body">
                                        <div v-if="calculationResult" class="calculation-result">
                                            <!-- Summary -->
                                            <div class="alert alert-info">
                                                <h6>{{ __('calculation_summary') }}</h6>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <strong>{{ __('total_charge') }}:</strong> ₹{{ calculationResult.total_charge }}
                                                    </div>
                                                    <div class="col-6">
                                                        <strong>{{ __('distance') }}:</strong> {{ calculationResult.distance }} km
                                                    </div>
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-6">
                                                        <strong>{{ __('estimated_time') }}:</strong> {{ calculationResult.estimated_time }} min
                                                    </div>
                                                    <div class="col-6">
                                                        <strong>{{ __('zone') }}:</strong> {{ calculationResult.zone_name || 'N/A' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Breakdown -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <h6>{{ __('charge_breakdown') }}</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm">
                                                            <tbody>
                                                                <tr v-if="calculationResult.base_charge > 0">
                                                                    <td>{{ __('base_charge') }}</td>
                                                                    <td class="text-end">₹{{ calculationResult.base_charge }}</td>
                                                                </tr>
                                                                <tr v-if="calculationResult.distance_charge > 0">
                                                                    <td>{{ __('distance_charge') }}</td>
                                                                    <td class="text-end">₹{{ calculationResult.distance_charge }}</td>
                                                                </tr>
                                                                <tr v-if="calculationResult.peak_hour_charge > 0">
                                                                    <td>{{ __('peak_hour_charge') }}</td>
                                                                    <td class="text-end">₹{{ calculationResult.peak_hour_charge }}</td>
                                                                </tr>
                                                                <tr v-if="calculationResult.weather_surge_charge > 0">
                                                                    <td>{{ __('weather_surge_charge') }}</td>
                                                                    <td class="text-end">₹{{ calculationResult.weather_surge_charge }}</td>
                                                                </tr>
                                                                <tr v-if="calculationResult.express_delivery_charge > 0">
                                                                    <td>{{ __('express_delivery_charge') }}</td>
                                                                    <td class="text-end">₹{{ calculationResult.express_delivery_charge }}</td>
                                                                </tr>
                                                                <tr v-if="calculationResult.free_delivery_discount > 0">
                                                                    <td class="text-success">{{ __('free_delivery_discount') }}</td>
                                                                    <td class="text-end text-success">-₹{{ calculationResult.free_delivery_discount }}</td>
                                                                </tr>
                                                                <tr class="table-active">
                                                                    <td><strong>{{ __('total_delivery_charge') }}</strong></td>
                                                                    <td class="text-end"><strong>₹{{ calculationResult.total_charge }}</strong></td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Additional Info -->
                                            <div class="card">
                                                <div class="card-header">
                                                    <h6>{{ __('additional_information') }}</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <small class="text-muted">{{ __('calculation_method') }}:</small><br>
                                                            <strong>{{ calculationResult.calculation_method }}</strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">{{ __('configuration_used') }}:</small><br>
                                                            <strong>{{ calculationResult.config_name }}</strong>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-12">
                                                            <small class="text-muted">{{ __('notes') }}:</small><br>
                                                            <span>{{ calculationResult.notes || 'No additional notes' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-else class="text-center text-muted">
                                            <i class="fas fa-calculator fa-3x mb-3"></i>
                                            <p>{{ __('enter_parameters_and_calculate') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Test History -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h5>{{ __('test_history') }}</h5>
                                            <button class="btn btn-sm btn-outline-danger" @click="clearHistory">
                                                <i class="fas fa-trash"></i> {{ __('clear_history') }}
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>{{ __('timestamp') }}</th>
                                                        <th>{{ __('location') }}</th>
                                                        <th>{{ __('order_amount') }}</th>
                                                        <th>{{ __('total_charge') }}</th>
                                                        <th>{{ __('distance') }}</th>
                                                        <th>{{ __('actions') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="test in testHistory" :key="test.id">
                                                        <td>{{ formatDate(test.timestamp) }}</td>
                                                        <td>{{ test.location }}</td>
                                                        <td>₹{{ test.orderAmount }}</td>
                                                        <td>₹{{ test.totalCharge }}</td>
                                                        <td>{{ test.distance }} km</td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" @click="loadFromHistory(test)">
                                                                <i class="fas fa-redo"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    <tr v-if="testHistory.length === 0">
                                                        <td colspan="6" class="text-center text-muted">
                                                            {{ __('no_test_history') }}
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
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
import axios from 'axios'

export default {
    name: 'DeliveryChargeTestCalculator',
    data() {
        return {
            form: {
                address: '',
                latitude: '',
                longitude: '',
                orderAmount: 0,
                sellerIds: [],
                deliveryTime: '',
                weather: '',
                expressDelivery: false
            },
            sellers: [],
            calculationResult: null,
            testHistory: []
        }
    },
    mounted() {
        this.loadSellers()
        this.loadTestHistory()
    },
    methods: {
        async loadSellers() {
            try {
                const response = await axios.get(this.$apiUrl + '/sellers')
                this.sellers = response.data.data
            } catch (error) {
                console.error('Error loading sellers:', error)
                this.$toast.error(this.__('error_loading_sellers'))
            }
        },
        getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.form.latitude = position.coords.latitude
                        this.form.longitude = position.coords.longitude
                        this.$toast.success(this.__('location_obtained_successfully'))
                    },
                    (error) => {
                        console.error('Error getting location:', error)
                        this.$toast.error(this.__('error_getting_location'))
                    }
                )
            } else {
                this.$toast.error(this.__('geolocation_not_supported'))
            }
        },
        loadPreset(type) {
            switch (type) {
                case 'nearby':
                    this.form.latitude = '28.6139'
                    this.form.longitude = '77.2090'
                    this.form.orderAmount = 500
                    this.form.deliveryTime = '14:00'
                    this.form.weather = 'sunny'
                    this.form.expressDelivery = false
                    break
                case 'peak_hour':
                    this.form.latitude = '28.6139'
                    this.form.longitude = '77.2090'
                    this.form.orderAmount = 300
                    this.form.deliveryTime = '18:00'
                    this.form.weather = 'sunny'
                    this.form.expressDelivery = false
                    break
                case 'bad_weather':
                    this.form.latitude = '28.6139'
                    this.form.longitude = '77.2090'
                    this.form.orderAmount = 800
                    this.form.deliveryTime = '15:00'
                    this.form.weather = 'rainy'
                    this.form.expressDelivery = false
                    break
                case 'express':
                    this.form.latitude = '28.6139'
                    this.form.longitude = '77.2090'
                    this.form.orderAmount = 1000
                    this.form.deliveryTime = '12:00'
                    this.form.weather = 'sunny'
                    this.form.expressDelivery = true
                    break
            }
            this.$toast.success(this.__('preset_loaded_successfully'))
        },
        async calculateDeliveryCharge() {
            try {
                const payload = {
                    latitude: parseFloat(this.form.latitude),
                    longitude: parseFloat(this.form.longitude),
                    seller_ids: this.form.sellerIds,
                    order_amount: parseFloat(this.form.orderAmount),
                    time: this.form.deliveryTime,
                    weather: this.form.weather,
                    express_delivery: this.form.expressDelivery
                }

                const response = await axios.post(this.$apiUrl + '/delivery-charge-test/calculate', payload)
                this.calculationResult = response.data.data
                
                // Save to history
                this.saveToHistory()
                
                this.$toast.success(this.__('calculation_completed_successfully'))
            } catch (error) {
                console.error('Error calculating delivery charge:', error)
                this.$toast.error(this.__('error_calculating_delivery_charge'))
            }
        },
        saveToHistory() {
            const testRecord = {
                id: Date.now(),
                timestamp: new Date(),
                location: this.form.address || `${this.form.latitude}, ${this.form.longitude}`,
                orderAmount: this.form.orderAmount,
                totalCharge: this.calculationResult.total_charge,
                distance: this.calculationResult.distance,
                formData: { ...this.form }
            }

            this.testHistory.unshift(testRecord)
            
            // Keep only last 10 records
            if (this.testHistory.length > 10) {
                this.testHistory = this.testHistory.slice(0, 10)
            }

            // Save to localStorage
            localStorage.setItem('deliveryChargeTestHistory', JSON.stringify(this.testHistory))
        },
        loadFromHistory(test) {
            this.form = { ...test.formData }
            this.calculationResult = null
            this.$toast.success(this.__('test_loaded_from_history'))
        },
        loadTestHistory() {
            const history = localStorage.getItem('deliveryChargeTestHistory')
            if (history) {
                try {
                    this.testHistory = JSON.parse(history)
                } catch (error) {
                    console.error('Error loading test history:', error)
                    this.testHistory = []
                }
            }
        },
        clearHistory() {
            if (confirm(this.__('confirm_clear_history'))) {
                this.testHistory = []
                localStorage.removeItem('deliveryChargeTestHistory')
                this.$toast.success(this.__('history_cleared_successfully'))
            }
        },
        formatDate(date) {
            return new Date(date).toLocaleString()
        }
    }
}
</script>

<style scoped>
.calculation-result {
    max-height: 600px;
    overflow-y: auto;
}
</style>
