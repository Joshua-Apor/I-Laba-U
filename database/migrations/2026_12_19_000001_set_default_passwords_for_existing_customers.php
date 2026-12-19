<?php

use App\Models\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Give customers without a password the default one (name without spaces + 123).
     */
    public function up(): void
    {
        DB::table('customers')
            ->whereNull('password')
            ->orderBy('customer_id')
            ->chunkById(100, function ($customers): void {
                foreach ($customers as $customer) {
                    DB::table('customers')
                        ->where('customer_id', $customer->customer_id)
                        ->update(['password' => Hash::make(Customer::defaultPasswordFor((string) $customer->name))]);
                }
            }, 'customer_id');
    }

    public function down(): void
    {
        // Passwords cannot be safely reverted.
    }
};
