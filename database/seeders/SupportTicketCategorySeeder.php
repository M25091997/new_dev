<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SupportTicketCategory;

class SupportTicketCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $categories = [
            [
                'name' => 'Products & Cataloging',
                'icon' => 'tag',
                'order' => 1,
                'subcategories' => [
                    'Product not getting saved or published',
                    'Product image upload issues',
                    'Brand, Unit, or Tax configuration problems',
                    'Product visibility or status issues',
                    'Unable to add product variants',
                    'Product pricing or discount issues',
                    'Product editing or deletion issues',
                    'Other product-related issues',
                ]
            ],
            [
                'name' => 'Stock Management',
                'icon' => 'box',
                'order' => 2,
                'subcategories' => [
                    'Stock not updating correctly',
                    'Unable to update inventory',
                    'Stock count mismatch',
                    'Low stock alerts not working',
                    'Other stock-related issues',
                ]
            ],
            [
                'name' => 'Orders & Delivery',
                'icon' => 'shopping-cart',
                'order' => 3,
                'subcategories' => [
                    'Order not appearing in dashboard',
                    'Unable to update order status',
                    'Delivery assignment issues',
                    'Order cancellation problems',
                    'Invoice generation issues',
                    'Other order-related issues',
                ]
            ],
            [
                'name' => 'Payments & Withdrawals',
                'icon' => 'wallet',
                'order' => 4,
                'subcategories' => [
                    'Payment not received',
                    'Withdrawal request pending',
                    'Commission calculation issues',
                    'Transaction history mismatch',
                    'Other payment-related issues',
                ]
            ],
            [
                'name' => 'Account & Profile',
                'icon' => 'user',
                'order' => 5,
                'subcategories' => [
                    'Unable to update profile',
                    'Login or password issues',
                    'Store status not changing',
                    'Verification document issues',
                    'Other account-related issues',
                ]
            ],
            [
                'name' => 'Categories & Brands',
                'icon' => 'tag',
                'order' => 6,
                'subcategories' => [
                    'Category not visible',
                    'Unable to add brand',
                    'Category selection issues',
                    'Other category-related issues',
                ]
            ],
            [
                'name' => 'Reports & Analytics',
                'icon' => 'bar-chart',
                'order' => 7,
                'subcategories' => [
                    'Reports not loading',
                    'Data mismatch in reports',
                    'Export functionality issues',
                    'Other report-related issues',
                ]
            ],
            [
                'name' => 'Technical Support',
                'icon' => 'tool',
                'order' => 8,
                'subcategories' => [
                    'Page not loading',
                    'Feature not working',
                    'Error messages',
                    'Mobile app issues',
                    'Other technical issues',
                ]
            ],
            [
                'name' => 'Others',
                'icon' => 'help-circle',
                'order' => 9,
                'subcategories' => [
                    'General inquiry',
                    'Feature request',
                    'Other issues',
                ]
            ],
        ];

        foreach ($categories as $categoryData) {
            $category = SupportTicketCategory::create([
                'name' => $categoryData['name'],
                'icon' => $categoryData['icon'],
                'order' => $categoryData['order'],
                'status' => 1,
            ]);

            // Create subcategories
            $subOrder = 1;
            foreach ($categoryData['subcategories'] as $subCategoryName) {
                SupportTicketCategory::create([
                    'name' => $subCategoryName,
                    'parent_id' => $category->id,
                    'order' => $subOrder,
                    'status' => 1,
                ]);
                $subOrder++;
            }
        }

        $this->command->info('Support ticket categories seeded successfully!');
    }
}

