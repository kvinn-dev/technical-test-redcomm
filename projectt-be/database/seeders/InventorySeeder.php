<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $jakarta = Warehouse::updateOrCreate(
            ['code' => 'JKT-01'],
            ['name' => 'Jakarta Central', 'is_active' => true]
        );

        $surabaya = Warehouse::updateOrCreate(
            ['code' => 'SBY-01'],
            ['name' => 'Surabaya Hub', 'is_active' => true]
        );

        $bandung = Warehouse::updateOrCreate(
            ['code' => 'BDG-01'],
            ['name' => 'Bandung Depot', 'is_active' => true]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@example.test'],
            ['name' => 'Warehouse Staff', 'role' => User::ROLE_STAFF, 'password' => 'password']
        );
        $staff->warehouses()->sync([$jakarta->id]);

        $manager = User::updateOrCreate(
            ['email' => 'manager@example.test'],
            ['name' => 'Warehouse Manager', 'role' => User::ROLE_MANAGER, 'password' => 'password']
        );
        $manager->warehouses()->sync([$jakarta->id, $surabaya->id]);

        $purchasing = User::updateOrCreate(
            ['email' => 'purchasing@example.test'],
            ['name' => 'Purchasing Officer', 'role' => User::ROLE_PURCHASING, 'password' => 'password']
        );
        $purchasing->warehouses()->sync([$jakarta->id, $surabaya->id]);

        $auditor = User::updateOrCreate(
            ['email' => 'auditor@example.test'],
            ['name' => 'Inventory Auditor', 'role' => User::ROLE_AUDITOR, 'password' => 'password']
        );
        $auditor->warehouses()->sync([$jakarta->id, $bandung->id]);

        $electronics = Category::firstOrCreate(['name' => 'Electronics']);
        $packaging = Category::firstOrCreate(['name' => 'Packaging']);
        $office = Category::firstOrCreate(['name' => 'Office Supplies']);

        $productsData = [
            ['sku' => 'ELC-001', 'name' => 'Barcode Scanner', 'category_id' => $electronics->id, 'unit' => 'pcs', 'reorder_level' => 10],
            ['sku' => 'ELC-002', 'name' => 'Thermal Printer', 'category_id' => $electronics->id, 'unit' => 'pcs', 'reorder_level' => 5],
            ['sku' => 'PKG-001', 'name' => 'Corrugated Box M', 'category_id' => $packaging->id, 'unit' => 'box', 'reorder_level' => 50],
            ['sku' => 'PKG-002', 'name' => 'Bubble Wrap Roll', 'category_id' => $packaging->id, 'unit' => 'roll', 'reorder_level' => 15],
            ['sku' => 'OFC-001', 'name' => 'Shipping Label A6', 'category_id' => $office->id, 'unit' => 'pack', 'reorder_level' => 20],
            ['sku' => 'OFC-002', 'name' => 'Packing Tape 48mm', 'category_id' => $office->id, 'unit' => 'roll', 'reorder_level' => 30],
        ];

        $products = [];
        foreach ($productsData as $data) {
            $products[$data['sku']] = Product::updateOrCreate(
                ['sku' => $data['sku']],
                array_merge($data, ['is_active' => true])
            );
        }

        $stockMatrix = [
            'ELC-001' => [$jakarta->id => 25, $surabaya->id => 8,  $bandung->id => 12],
            'ELC-002' => [$jakarta->id => 4,  $surabaya->id => 12, $bandung->id => 6],
            'PKG-001' => [$jakarta->id => 120, $surabaya->id => 35, $bandung->id => 80],
            'PKG-002' => [$jakarta->id => 10, $surabaya->id => 22, $bandung->id => 18],
            'OFC-001' => [$jakarta->id => 40, $surabaya->id => 15, $bandung->id => 25],
            'OFC-002' => [$jakarta->id => 60, $surabaya->id => 45, $bandung->id => 10],
        ];

        foreach ($stockMatrix as $sku => $warehouseStocks) {
            $product = $products[$sku];
            foreach ($warehouseStocks as $warehouseId => $qty) {
                Stock::updateOrCreate(
                    ['product_id' => $product->id, 'warehouse_id' => $warehouseId],
                    ['quantity' => $qty]
                );
            }
        }

        if (StockMovement::count() === 0) {
            $scanner = $products['ELC-001'];
            $transferRef = (string) Str::uuid();

            StockMovement::create([
                'product_id' => $scanner->id,
                'warehouse_id' => $jakarta->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => 30,
                'note' => 'Initial stock receiving',
                'created_by' => $staff->id,
                'created_at' => now()->subDays(2),
            ]);

            StockMovement::create([
                'product_id' => $scanner->id,
                'warehouse_id' => $jakarta->id,
                'type' => StockMovement::TYPE_OUT,
                'quantity' => 5,
                'transfer_reference' => $transferRef,
                'note' => 'Seeded transfer out to Surabaya Hub',
                'created_by' => $manager->id,
                'created_at' => now()->subDay(),
            ]);

            StockMovement::create([
                'product_id' => $scanner->id,
                'warehouse_id' => $surabaya->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => 5,
                'transfer_reference' => $transferRef,
                'note' => 'Seeded transfer in from Jakarta Central',
                'created_by' => $manager->id,
                'created_at' => now()->subDay(),
            ]);
        }
    }
}
