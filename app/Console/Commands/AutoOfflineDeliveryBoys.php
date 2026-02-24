<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DeliveryBoy;
use App\Models\DeliveryBoyGigBooking;
use App\Models\Order;
use App\Models\OrderStatusList;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutoOfflineDeliveryBoys extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delivery-boys:auto-offline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically set delivery boys offline when they have no active gig bookings and no active orders';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting auto-offline process for delivery boys...');
        
        $today = Carbon::today();
        $currentTime = Carbon::now();
        
        // Step 1: Reset expired gig bookings
        $expiredCount = $this->resetExpiredBookings($today, $currentTime);
        
        // Step 2: Check all online delivery boys
        $offlineCount = $this->setOfflineDeliveryBoysWithoutBookings();
        
        $this->info("Process completed:");
        $this->info("- Expired bookings reset: {$expiredCount}");
        $this->info("- Delivery boys set offline: {$offlineCount}");
        
        Log::info('Auto-offline cron job completed', [
            'expired_bookings_count' => $expiredCount,
            'offline_delivery_boys_count' => $offlineCount,
            'executed_at' => Carbon::now()->format('Y-m-d H:i:s')
        ]);
        
        return Command::SUCCESS;
    }

    /**
     * Reset expired gig bookings
     *
     * @param Carbon $today
     * @param Carbon $currentTime
     * @return int
     */
    private function resetExpiredBookings($today, $currentTime)
    {
        // Get all active bookings
        $activeBookings = DeliveryBoyGigBooking::with('gig')
            ->where('status', 'booked')
            ->get();
        
        $expiredCount = 0;
        
        foreach ($activeBookings as $booking) {
            $shouldExpire = false;
            
            // Check if booking date is in the past (daily reset)
            $bookingDate = Carbon::parse($booking->booking_date);
            if ($bookingDate->lt($today)) {
                $shouldExpire = true;
            }
            
            // Check if gig time slot has expired (time-based reset)
            if ($booking->gig) {
                $gigEndTime = Carbon::parse($booking->gig->end_time);
                if ($gigEndTime->lt($currentTime)) {
                    $shouldExpire = true;
                }
            }
            
            if ($shouldExpire) {
                // Cancel the booking
                $booking->update([
                    'status' => 'cancelled',
                    'cancelled_at' => Carbon::now()
                ]);
                
                // Decrease gig booking count
                if ($booking->gig) {
                    $booking->gig->decrement('current_bookings');
                }
                
                $expiredCount++;
            }
        }
        
        return $expiredCount;
    }

    /**
     * Set offline delivery boys who don't have active bookings and no active orders
     *
     * @return int
     */
    private function setOfflineDeliveryBoysWithoutBookings()
    {
        // Get all online delivery boys
        $onlineDeliveryBoys = DeliveryBoy::where('is_available', 1)
            ->where('status', 1) // Active delivery boys only
            ->get();
        
        $offlineCount = 0;
        
        foreach ($onlineDeliveryBoys as $deliveryBoy) {
            // Check if delivery boy has any active bookings
            $hasActiveBookings = DeliveryBoyGigBooking::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', 'booked')
                ->exists();
            
            // Check if delivery boy has any active orders
            $hasActiveOrders = $this->hasActiveOrders($deliveryBoy->id);
            
            // If no active bookings AND no active orders, set offline
            if (!$hasActiveBookings && !$hasActiveOrders) {
                $deliveryBoy->is_available = 0;
                $deliveryBoy->save();
                $offlineCount++;
                
                Log::info('Auto-offline: Delivery boy set offline - no active bookings or orders', [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'name' => $deliveryBoy->name,
                    'has_active_bookings' => false,
                    'has_active_orders' => false
                ]);
            } elseif (!$hasActiveBookings && $hasActiveOrders) {
                // Log but don't set offline if they have active orders
                Log::info('Auto-offline: Delivery boy kept online - has active orders', [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'name' => $deliveryBoy->name,
                    'has_active_bookings' => false,
                    'has_active_orders' => true
                ]);
            }
        }
        
        return $offlineCount;
    }

    /**
     * Check if delivery boy has active orders
     *
     * @param int $deliveryBoyId
     * @return bool
     */
    private function hasActiveOrders($deliveryBoyId)
    {
        // Active orders are those that are:
        // - Assigned to delivery boy
        // - Not delivered yet
        // - In progress (assigned, reached_seller, picked_up, reached_customer)
        
        $activeOrderCount = Order::where('delivery_boy_id', $deliveryBoyId)
            ->whereIn('active_status', [
                OrderStatusList::$processed,      // 3 = Delivery Boy Assigned
                OrderStatusList::$shipped,        // 4 = Pickuped
                OrderStatusList::$outForDelivery, // 5 = Out For Delivery
                OrderStatusList::$reached         // 10 = Reached
            ])
            ->whereIn('delivery_status', ['assigned', 'reached_seller', 'picked_up', 'reached_customer'])
            ->count();
        
        return $activeOrderCount > 0;
    }
}

