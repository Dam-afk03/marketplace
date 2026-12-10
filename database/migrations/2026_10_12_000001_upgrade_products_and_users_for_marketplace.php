<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            if (Schema::hasColumn('products', 'login-via') && ! Schema::hasColumn('products', 'login_via')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->renameColumn('login-via', 'login_via');
                });
            }

            if (! Schema::hasColumn('products', 'slug')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->string('slug')->nullable()->after('nama');
                });

                foreach (DB::table('products')->select('id', 'nama')->get() as $product) {
                    $base = Str::slug($product->nama ?: 'akun');
                    $slug = $base.'-'.$product->id;
                    DB::table('products')->where('id', $product->id)->update(['slug' => $slug]);
                }

                Schema::table('products', function (Blueprint $table) {
                    $table->unique('slug');
                });
            }

            if (! Schema::hasColumn('products', 'sold_at')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->timestamp('sold_at')->nullable();
                });
            }

            if (! Schema::hasColumn('products', 'created_at')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->timestamps();
                });
            }

            // Normalisasi nilai lama sebelum memperketat pilihan status.
            DB::table('products')->whereIn('status', ['1', 'true', 'tersedia'])->update(['status' => 'tersedia']);
            DB::table('products')->whereIn('status', ['0', 'false', 'terjual'])->update(['status' => 'terjual']);
            DB::table('products')->whereNotIn('status', ['tersedia', 'terjual'])->update(['status' => 'tersedia']);

            Schema::table('products', function (Blueprint $table) {
                $table->enum('status', ['tersedia', 'terjual'])->default('tersedia')->change();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 30)->nullable();
                }
                if (! Schema::hasColumn('users', 'role')) {
                    $table->enum('role', ['user', 'admin'])->default('user');
                }
            });
        }
    }

    public function down(): void
    {
        // Migrasi ini tidak menghapus data pengguna/produk saat rollback.
    }
};
