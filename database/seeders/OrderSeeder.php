<?php

namespace Database\Seeders;

use App\Models\DetailOrder;
use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $orders = [
            [
                'user_id' => 2,
                'event_id' => 1,
                'order_date' => '2024-06-01 10:00:00',
                'total_harga' => 1500000,
            ],
            [
                'user_id' => 2,
                'event_id' => 2,
                'order_date' => '2024-06-01 11:00:00',
                'total_harga' => 200000,
            ],
        ];

        $order_details = [
            [
                'order_id' => 1,
                'tiket_id' => 1,
                'jumlah' => 1,
                'subtotal_harga' => 1500000,
            ],
            [
                'order_id' => 2,
                'tiket_id' => 3,
                'jumlah' => 1,
                'subtotal_harga' => 200000,
            ],
        ];

        foreach ($orders as $order) {
            Order::create($order);
        }

        $detailOrders = [
            [
                'order_id' => 1,
                'tiket_id' => 1,
                'jumlah' => 2,
                'subtotal_harga' => 3000000,
            ],
            [
                'order_id' => 2,
                'tiket_id' => 2,
                'jumlah' => 1,
                'subtotal_harga' => 500000,
            ],
        ];

        foreach ($detailOrders as $detailOrder) {
            DetailOrder::create($detailOrder);
        }
    }
}
