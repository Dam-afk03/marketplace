<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di file .env sebelum menjalankan seeder.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = env('ADMIN_NAME', 'Admin NekoStore');
        $admin->password = Hash::make($password);
        $admin->role = 'admin';
        $admin->save();

        $products = [
            ['nama' => 'Akun Free Fire Sultan', 'game' => 'ff', 'harga' => 400000, 'stok' => 1, 'rank' => 'Grandmaster', 'level' => 65, 'login_via' => 'Google', 'deskripsi' => "Rank Grandmaster, level 65\nLogin via Google\nSemua akun dicek admin sebelum dijual\nHubungi admin untuk detail skin dan koleksi", 'gambar' => null],
            ['nama' => 'Akun Free Fire Koleksi Skin', 'game' => 'ff', 'harga' => 85000, 'stok' => 1, 'rank' => 'Heroic', 'level' => 48, 'login_via' => 'Facebook', 'deskripsi' => "Rank Heroic, level 48\nLogin via Facebook\nFokus koleksi skin\nSemua akun dicek admin sebelum dijual", 'gambar' => null],
            ['nama' => 'Akun Mobile Legends Mythic', 'game' => 'ml', 'harga' => 250000, 'stok' => 1, 'rank' => 'Mythical Glory', 'level' => 55, 'login_via' => 'Moonton', 'deskripsi' => "Rank Mythical Glory, level 55\nLogin via Moonton\nSemua akun dicek admin sebelum dijual\nHubungi admin untuk detail hero dan skin", 'gambar' => null],
            ['nama' => 'Akun Mobile Legends Pemula', 'game' => 'ml', 'harga' => 50000, 'stok' => 1, 'rank' => 'Epic', 'level' => 25, 'login_via' => 'Moonton', 'deskripsi' => "Rank Epic, level 25\nLogin via Moonton\nCocok untuk pemain pemula\nSemua akun dicek admin sebelum dijual", 'gambar' => null],
        ];

        foreach ($products as $item) {
            $slug = Str::slug($item['nama']);
            Product::updateOrCreate(['slug' => $slug], [...$item, 'slug' => $slug, 'status' => 'tersedia']);
        }
    }
}
