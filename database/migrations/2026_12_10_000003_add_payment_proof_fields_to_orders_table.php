<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'payment_proof')) {
                $table->string('payment_proof')->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('orders', 'payment_proof_uploaded_at')) {
                $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof');
            }
            if (! Schema::hasColumn('orders', 'payment_proof_notified_at')) {
                $table->timestamp('payment_proof_notified_at')->nullable()->after('payment_proof_uploaded_at');
            }
            if (! Schema::hasColumn('orders', 'payment_rejection_reason')) {
                $table->string('payment_rejection_reason', 500)->nullable()->after('payment_proof_notified_at');
            }
            if (! Schema::hasColumn('orders', 'payment_verified_at')) {
                $table->timestamp('payment_verified_at')->nullable()->after('payment_rejection_reason');
            }
            if (! Schema::hasColumn('orders', 'verified_by')) {
                $table->foreignId('verified_by')
                    ->nullable()
                    ->after('payment_verified_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }

            $cols = array_filter([
                'payment_proof',
                'payment_proof_uploaded_at',
                'payment_proof_notified_at',
                'payment_rejection_reason',
                'payment_verified_at',
            ], fn ($col) => Schema::hasColumn('orders', $col));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
