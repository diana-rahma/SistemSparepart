<?php

namespace Tests\Feature;

use App\Models\Sparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemovedCartOrderFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_and_order_routes_are_no_longer_available(): void
    {
        foreach ([
            'cart.index',
            'cart.add',
            'cart.update',
            'cart.remove',
            'cart.clear',
            'orders.index',
            'orders.store',
            'orders.update_status',
            'admin.orders.index',
            'admin.orders.show',
            'admin.orders.edit',
            'admin.orders.update',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route [{$routeName}] should be removed.");
        }

        $this->get('/cart')->assertNotFound();
        $this->get('/orders')->assertNotFound();
        $this->get('/admin/orders')->assertNotFound();
    }

    public function test_cart_and_order_tables_are_removed_by_migration(): void
    {
        foreach (['carts', 'orders', 'order_items'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table [{$table}] should be removed.");
        }

        $migration = require database_path('migrations/2026_12_21_000001_drop_cart_and_order_tables.php');
        $migration->down();

        foreach (['carts', 'orders', 'order_items'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table [{$table}] should be restored by rollback.");
        }

        $migration->up();

        foreach (['carts', 'orders', 'order_items'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table [{$table}] should be dropped by migration.");
        }
    }

    public function test_catalog_detail_still_works_without_cart_controls(): void
    {
        $user = User::factory()->create(['role' => 'pembeli']);
        $sparepart = Sparepart::create([
            'nama_sparepart' => 'Sparepart Test',
            'gambar' => 'sparepart-test.png',
        ]);

        $this->actingAs($user)
            ->get(route('spareparts.detail', ['vehicleId' => 1, 'sparepartId' => $sparepart->id]))
            ->assertOk()
            ->assertDontSee('Tambah ke Keranjang')
            ->assertDontSee('Keranjang')
            ->assertDontSee('Pesanan');
    }

    public function test_admin_dashboard_no_longer_shows_order_widgets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Permintaan Hari Ini')
            ->assertDontSee('Permintaan Sparepart Terbaru')
            ->assertDontSee('Pesanan Masuk');
    }
}
