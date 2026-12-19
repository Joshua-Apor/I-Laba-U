<?php

/*
 * UI-ONLY PLACEHOLDER DATA for the customer pages.
 * Field names mirror the laundry_orders / order_services tables so the
 * backend can later replace this file with the customer's real orders.
 */
return [
    [
        'order_id' => 1042, 'order_date' => '2026-12-17', 'order_time' => '10:15', 'order_type' => 'Drop Off',
        'laundry_weight' => 6.5, 'status' => 'Processing', 'pickup_date' => '2026-12-19', 'storage_fee' => 0,
        'payment_method' => null, 'total_amount' => 325.00, 'amount_paid' => 0.00, 'balance' => 325.00,
        'items' => [
            ['name' => 'Wash, Dry & Fold', 'quantity' => 1, 'service_fee' => 260.00],
            ['name' => 'Fabric Conditioner', 'quantity' => 2, 'service_fee' => 65.00],
        ],
    ],
    [
        'order_id' => 1038, 'order_date' => '2026-12-15', 'order_time' => '16:40', 'order_type' => 'Drop Off',
        'laundry_weight' => 4.0, 'status' => 'Ready for Pickup', 'pickup_date' => '2026-12-17', 'storage_fee' => 0,
        'payment_method' => 'GCash', 'total_amount' => 240.00, 'amount_paid' => 100.00, 'balance' => 140.00,
        'items' => [
            ['name' => 'Wash, Dry & Fold', 'quantity' => 1, 'service_fee' => 200.00],
            ['name' => 'Detergent', 'quantity' => 1, 'service_fee' => 40.00],
        ],
    ],
    [
        'order_id' => 1021, 'order_date' => '2026-12-08', 'order_time' => '09:05', 'order_type' => 'Self Service',
        'laundry_weight' => null, 'status' => 'Completed', 'pickup_date' => '2026-12-08', 'storage_fee' => 0,
        'payment_method' => 'Cash', 'total_amount' => 180.00, 'amount_paid' => 180.00, 'balance' => 0.00,
        'items' => [
            ['name' => 'Self-Service Wash (load)', 'quantity' => 2, 'service_fee' => 60.00],
            ['name' => 'Self-Service Dry (load)', 'quantity' => 2, 'service_fee' => 30.00],
        ],
    ],
    [
        'order_id' => 1009, 'order_date' => '2026-11-29', 'order_time' => '14:30', 'order_type' => 'Drop Off',
        'laundry_weight' => 8.0, 'status' => 'Completed', 'pickup_date' => '2026-12-02', 'storage_fee' => 30.00,
        'payment_method' => 'Cash', 'total_amount' => 550.00, 'amount_paid' => 550.00, 'balance' => 0.00,
        'items' => [
            ['name' => 'Wash, Dry & Fold', 'quantity' => 1, 'service_fee' => 400.00],
            ['name' => 'Comforter Wash', 'quantity' => 1, 'service_fee' => 120.00],
        ],
    ],
    [
        'order_id' => 987, 'order_date' => '2026-11-12', 'order_time' => '11:20', 'order_type' => 'Drop Off',
        'laundry_weight' => 3.0, 'status' => 'Cancelled', 'pickup_date' => null, 'storage_fee' => 0,
        'payment_method' => null, 'total_amount' => 150.00, 'amount_paid' => 0.00, 'balance' => 0.00,
        'items' => [
            ['name' => 'Wash, Dry & Fold', 'quantity' => 1, 'service_fee' => 150.00],
        ],
    ],
];
