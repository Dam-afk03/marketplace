<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'buyer_name')) {
                $table->string('buyer_name', 100)->nullable()->after('product_id');
            }
            if (! Schema::hasColumn('orders', 'buyer_email')) {
                $table->string('buyer_email')->nullable()->after('buyer_name');
            }
            if (! Schema::hasColumn('orders', 'buyer_whatsapp')) {
                $table->string('buyer_whatsapp', 30)->nullable()->after('buyer_email');
            }
            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 60)->default('whatsapp_manual')->after('harga');
            }
            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 40)->default('menunggu_pembayaran')->after('payment_method');
            }
        });

        // Perluas kolom status agar mendukung menunggu_verifikasi & diproses secara portabel di MySQL dan SQLite.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY status VARCHAR(30) NOT NULL DEFAULT 'menunggu'");
        } else {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('status', 30)->default('menunggu')->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(
                ['buyer_name', 'buyer_email', 'buyer_whatsapp', 'payment_method', 'payment_status'],
                fn ($col) => Schema::hasColumn('orders', $col)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
