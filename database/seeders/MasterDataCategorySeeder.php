<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use Illuminate\Database\Seeder;

class MasterDataCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'key' => 'status',
                'name' => 'General Status',
                'description' => 'Common status values for application records.',
                'sort_order' => 1,
            ],
            [
                'key' => 'order-status',
                'name' => 'Order Status',
                'description' => 'Order processing statuses.',
                'sort_order' => 2,
            ],
            [
                'key' => 'payment-status',
                'name' => 'Payment Status',
                'description' => 'Payment transaction statuses.',
                'sort_order' => 3,
            ],
            [
                'key' => 'payment-method',
                'name' => 'Payment Method',
                'description' => 'Available payment methods.',
                'sort_order' => 4,
            ],
            [
                'key' => 'invoice-status',
                'name' => 'Invoice Status',
                'description' => 'Statuses used to manage hospital invoices.',
                'sort_order' => 14,
            ],
            [
                'key' => 'shipping-status',
                'name' => 'Shipping Status',
                'description' => 'Shipment and delivery statuses.',
                'sort_order' => 5,
            ],
            [
                'key' => 'priority',
                'name' => 'Priority',
                'description' => 'Common task and request priorities.',
                'sort_order' => 6,
            ],
            [
                'key' => 'gender',
                'name' => 'Gender',
                'description' => 'General gender options where required.',
                'sort_order' => 7,
            ],
            [
                'key' => 'blood-group',
                'name' => 'Blood Group',
                'description' => 'Blood group options for patient medical records.',
                'sort_order' => 13,
            ],
            [
                'key' => 'yes-no',
                'name' => 'Yes / No',
                'description' => 'Common boolean selection options.',
                'sort_order' => 8,
            ],
            [
                'key' => 'appointment-status',
                'name' => 'Appointment Status',
                'description' => 'Status options used to manage hospital appointments',
                'sort_order' => 9,
            ],
            [
                'key' => 'visit-status',
                'name' => 'Visit Status',
                'description' => 'Status options used to manage patient visits.',
                'sort_order' => 10,
            ],
            [
                'key' => 'prescription-status',
                'name' => 'Prescription Status',
                'description' => 'Status options used to manage prescriptions.',
                'sort_order' => 11,
            ],
            [
                'key' => 'dispensing-status',
                'name' => 'Dispensing Status',
                'description' => 'Status options used to manage medicine dispensings.',
                'sort_order' => 12,
            ],
        ];

        foreach ($categories as $category) {
            MasterDataCategory::firstOrCreate(
                ['key' => $category['key']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
