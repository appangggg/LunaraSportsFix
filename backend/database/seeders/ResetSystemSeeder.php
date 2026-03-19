<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ResetSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Disable foreign key constraints untuk menghindari error saat truncate
        Schema::disableForeignKeyConstraints();

        // 2. Truncate/Delete data lama
        DB::table('users')->truncate();
        DB::table('venues')->truncate();
        DB::table('courts')->truncate();
        DB::table('products')->truncate();
        DB::table('bookings')->truncate();
        DB::table('orders')->truncate();
        DB::table('mabars')->truncate();
        DB::table('mabar_participants')->truncate();
        DB::table('order_items')->truncate();

        // 3. Enable foreign key constraints kembali
        Schema::enableForeignKeyConstraints();

        // 4. Create Super Admin
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@lunara.com',
            'password' => Hash::make('password'),
            'role' => 'superadmin',
            'is_admin' => true,
        ]);

        // 5. Create Default Admin User
        $admin = User::create([
            'name' => 'Admin GOR',
            'email' => 'admin@lunara.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_admin' => true,
        ]);

        // 6. Create Default Venue ditautkan ke Admin
        Venue::create([
            'owner_id' => $admin->id, // Tautkan ke admin
            'name' => 'GOR Utama Lunara',
            'kategori' => 'Futsal',
            'lokasi' => 'Makassar',
            'phone' => '08123456789',
            'harga_mulai' => 0,
            'rating' => '0.0',
            'fasilitas_utama' => [],
            'fasilitas_lengkap' => [],
            'peraturan' => [],
            'status' => 'active',
            'open_time' => '08:00:00',
            'close_time' => '23:00:00',
        ]);
        // 7. Create 2 Normal Users
        User::create([
            'name' => 'User Biasa Satu',
            'email' => 'user1@lunara.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_admin' => false,
        ]);

        User::create([
            'name' => 'User Biasa Dua',
            'email' => 'user2@lunara.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_admin' => false,
        ]);
        
        $this->command->info('Factory Reset Completed: 1 Superadmin, 1 Admin GOR (beserta 1 Venue), dan 2 User berhasil dibuat.');
    }
}
