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
            if (! Schema::hasColumn('orders', 'product_name')) {
                $table->string('product_name')->nullable()->after('product_id');
            }
            if (! Schema::hasColumn('orders', 'product_game')) {
                $table->string('product_game', 20)->nullable()->after('product_name');
            }
        });

        if (DB::getDriverName() !== 'mysql') {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('product_id')->nullable()->change();
            });

            return;
        }

        $ordersProductCol = DB::selectOne(
            "SELECT COLUMN_TYPE, IS_NULLABLE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'orders'
               AND COLUMN_NAME = 'product_id'"
        );

        $productsIdCol = DB::selectOne(
            "SELECT COLUMN_TYPE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'products'
               AND COLUMN_NAME = 'id'"
        );

        if (! $ordersProductCol || ! $productsIdCol) {
            throw new RuntimeException('Kolom orders.product_id atau products.id tidak ditemukan pada skema MySQL.');
        }

        $ordersColType = strtolower(trim((string) $ordersProductCol->COLUMN_TYPE));
        $productsIdType = strtolower(trim((string) $productsIdCol->COLUMN_TYPE));

        if ($ordersColType !== $productsIdType) {
            throw new RuntimeException(
                "Tipe kolom orders.product_id ({$ordersColType}) tidak cocok dengan products.id ({$productsIdType})."
            );
        }

        $orphanCount = (int) DB::table('orders')
            ->leftJoin('products', 'orders.product_id', '=', 'products.id')
            ->whereNotNull('orders.product_id')
            ->whereNull('products.id')
            ->count();

        if ($orphanCount > 0) {
            throw new RuntimeException(
                "Rekonsiliasi dibatalkan: ditemukan {$orphanCount} baris orders dengan product_id yang tidak lagi ada di tabel products."
            );
        }

        $existingFks = DB::select(
            "SELECT rc.CONSTRAINT_NAME AS constraint_name,
                    kcu.COLUMN_NAME AS column_name,
                    rc.REFERENCED_TABLE_NAME AS referenced_table_name,
                    kcu.REFERENCED_COLUMN_NAME AS referenced_column_name,
                    rc.DELETE_RULE AS delete_rule,
                    rc.UPDATE_RULE AS update_rule
             FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
             JOIN INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu
               ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
              AND rc.TABLE_NAME = kcu.TABLE_NAME
              AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
               AND rc.TABLE_NAME = 'orders'
               AND kcu.COLUMN_NAME = 'product_id'
               AND kcu.ORDINAL_POSITION = 1"
        );

        $isNullable = strtoupper((string) $ordersProductCol->IS_NULLABLE) === 'YES';

        $isAlreadyCompliant = count($existingFks) === 1
            && strtolower((string) $existingFks[0]->column_name) === 'product_id'
            && strtolower((string) $existingFks[0]->referenced_table_name) === 'products'
            && strtolower((string) $existingFks[0]->referenced_column_name) === 'id'
            && strtoupper((string) $existingFks[0]->delete_rule) === 'RESTRICT'
            && in_array(strtoupper((string) $existingFks[0]->update_rule), ['NO ACTION', 'RESTRICT'], true);

        if ($isNullable && $isAlreadyCompliant) {
            return;
        }

        $droppedFks = [];

        try {
            foreach ($existingFks as $fk) {
                $fkName = str_replace('`', '', (string) $fk->constraint_name);
                DB::statement("ALTER TABLE `orders` DROP FOREIGN KEY `{$fkName}`");
                $droppedFks[] = $fkName;
            }

            if (! $isNullable) {
                DB::statement("ALTER TABLE `orders` MODIFY `product_id` {$productsIdCol->COLUMN_TYPE} NULL DEFAULT NULL");
            }

            $targetConstraint = 'orders_product_id_foreign';
            $nameOccupied = DB::selectOne(
                "SELECT CONSTRAINT_NAME
                 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE()
                   AND CONSTRAINT_NAME = ?",
                [$targetConstraint]
            );

            if ($nameOccupied) {
                $targetConstraint = 'orders_product_id_restrict_foreign';
            }

            DB::statement(
                "ALTER TABLE `orders` ADD CONSTRAINT `{$targetConstraint}` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE NO ACTION"
            );
        } catch (\Throwable $e) {
            $droppedList = $droppedFks !== [] ? implode(', ', $droppedFks) : 'tidak ada';
            throw new RuntimeException(
                "Gagal menyelesaikan rekonsiliasi FK orders.product_id (FK yang sempat dilepas: {$droppedList}). "
                . 'Karena MySQL melakukan commit per perintah DDL, periksa kondisi tabel orders lalu jalankan ulang migration setelah kendala teratasi. Detail: '
                . $e->getMessage(),
                0,
                $e
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration 2026_12_10_000005_reconcile_orders_product_fk_and_snapshot bersifat non-reversible '
            . 'untuk menjaga integritas data historis pesanan dan foreign key ON DELETE RESTRICT.'
        );
    }
};
