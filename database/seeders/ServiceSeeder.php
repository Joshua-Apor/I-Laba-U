<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            ['item_name' => 'Cellophane Blue', 'item_type' => 'Product', 'is_primary_service' => false, 'base_price' => 15, 'price_unit' => '/piece', 'available_for' => 'Both'],
            ['item_name' => 'Cellophane White', 'item_type' => 'Product', 'is_primary_service' => false, 'base_price' => 10, 'price_unit' => '/piece', 'available_for' => 'Both'],
            ['item_name' => 'Drop Off', 'item_type' => 'Service', 'is_primary_service' => true, 'base_price' => 35, 'price_unit' => '/kilo', 'available_for' => 'Drop Off'],
            ['item_name' => 'Dry', 'item_type' => 'Service', 'is_primary_service' => false, 'base_price' => 35, 'price_unit' => '/20 Mins', 'available_for' => 'Self Service'],
            ['item_name' => 'Sabon', 'item_type' => 'Product', 'is_primary_service' => false, 'base_price' => 10, 'price_unit' => '/piece', 'available_for' => 'Self Service'],
            ['item_name' => 'Self Service', 'item_type' => 'Service', 'is_primary_service' => true, 'base_price' => 65, 'price_unit' => '/load', 'available_for' => 'Self Service'],
        ];

        foreach ($services as $service) {
            $serviceExists = DB::table('product_and_service')
                ->where('item_name', $service['item_name'])
                ->exists();

            if (! $serviceExists) {
                DB::table('product_and_service')->insert([
                    ...$service,
                    'description' => null,
                    'deleted_at' => null,
                ]);
            }
        }
    }
}
