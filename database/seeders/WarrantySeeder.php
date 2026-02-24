<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Warranty;

class WarrantySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $warranties = [
            ['value' => '1_month', 'label' => '1 Month', 'sort_order' => 1],
            ['value' => '2_month', 'label' => '2 Month', 'sort_order' => 2],
            ['value' => '3_month', 'label' => '3 Month', 'sort_order' => 3],
            ['value' => '6_month', 'label' => '6 Month', 'sort_order' => 4],
            ['value' => '1_year', 'label' => '1 Year', 'sort_order' => 5],
            ['value' => '1_year_replacement', 'label' => '1 Year Replacement ( only for sagging)', 'sort_order' => 6],
            ['value' => '2_year', 'label' => '2 Year', 'sort_order' => 7],
            ['value' => '3_year', 'label' => '3 Year', 'sort_order' => 8],
            ['value' => '4_year', 'label' => '4 Year', 'sort_order' => 9],
            ['value' => '5_year', 'label' => '5 Year', 'sort_order' => 10],
            ['value' => '6_year', 'label' => '6 Year', 'sort_order' => 11],
            ['value' => '7_year', 'label' => '7 Year', 'sort_order' => 12],
            ['value' => '8_year', 'label' => '8 Year', 'sort_order' => 13],
            ['value' => '9_year', 'label' => '9 Year', 'sort_order' => 14],
            ['value' => '10_year', 'label' => '10 Year', 'sort_order' => 15],
            ['value' => '10_year_2_year_motor', 'label' => '10 years warrenty + 2 years motor', 'sort_order' => 16],
            ['value' => '11_year', 'label' => '11 Year', 'sort_order' => 17],
            ['value' => '12_year', 'label' => '12 Year', 'sort_order' => 18],
            ['value' => '13_year', 'label' => '13 Year', 'sort_order' => 19],
            ['value' => '14_year', 'label' => '14 Year', 'sort_order' => 20],
            ['value' => '15_year', 'label' => '15 Year', 'sort_order' => 21],
            ['value' => '2_year_on_product', 'label' => '2 years warranty on product', 'sort_order' => 22],
            ['value' => '5_year_on_glass', 'label' => '5 Year warranty on glass', 'sort_order' => 23],
            ['value' => '5_years_on_valve_burner', 'label' => '5 years on valve & burner', 'sort_order' => 24],
            ['value' => '5_years_on_glass', 'label' => '5 Year On Glass', 'sort_order' => 25],
            ['value' => '2_year_on_product_5_year_on_motor', 'label' => '2 year on Product 5 year on Motor warranty', 'sort_order' => 26],
            ['value' => '2_year_on_product_2_year_on_motor', 'label' => '2 year on Product 2 year on Motor warranty', 'sort_order' => 27],
        ];

        foreach ($warranties as $warranty) {
            Warranty::create($warranty);
        }
    }
}

