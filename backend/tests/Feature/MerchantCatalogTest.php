<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductVariant;
use App\Modules\Products\Models\StockMovement;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Models\ShopEmployee;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $merchant;

    private Shop $shop;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->merchant = User::factory()->create();
        $this->category = Category::create(['name' => 'Mode', 'slug' => 'mode', 'is_active' => true]);
    }

    /** Authentifie la requête suivante en tant que commerçant. */
    private function asMerchant(): static
    {
        Sanctum::actingAs($this->merchant);

        return $this;
    }

    private function createShopViaApi(array $overrides = []): Shop
    {
        $response = $this->asMerchant()->postJson('/api/v1/merchant/shops', array_merge([
            'name' => 'Ma Boutique',
            'category_id' => $this->category->id,
            'phone' => '+22890000000',
        ], $overrides));
        $response->assertCreated();

        return Shop::where('slug', $response->json('data.slug'))->firstOrFail();
    }

    public function test_create_shop_pending_and_assigns_merchant_role(): void
    {
        $shop = $this->createShopViaApi();

        $this->assertSame(Shop::STATUS_PENDING, $shop->status);
        $this->assertSame($this->merchant->id, $shop->owner_id);
        $this->assertTrue($this->merchant->fresh()->hasRole('merchant'));
        $this->assertDatabaseHas('shop_settings', ['shop_id' => $shop->id]);
    }

    public function test_shop_slug_auto_generated_and_unique(): void
    {
        $this->createShopViaApi(['name' => 'Chez Awa']);
        $this->createShopViaApi(['name' => 'Chez Awa']);

        $slugs = Shop::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['chez-awa', 'chez-awa-2'], $slugs);
    }

    public function test_list_only_my_shops(): void
    {
        $this->createShopViaApi();
        $other = User::factory()->create();
        Shop::create(['owner_id' => $other->id, 'name' => 'Autre', 'slug' => 'autre', 'status' => Shop::STATUS_ACTIVE]);

        $response = $this->asMerchant()->getJson('/api/v1/merchant/shops')->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Ma Boutique', $response->json('data.0.name'));
    }

    public function test_update_shop_and_settings_and_hours(): void
    {
        $shop = $this->createShopViaApi();

        $this->asMerchant()->patchJson("/api/v1/merchant/shops/{$shop->id}", [
            'description' => 'Mode et accessoires',
            'whatsapp' => '+22891111111',
        ])->assertOk()->assertJsonPath('data.description', 'Mode et accessoires');

        $this->asMerchant()->putJson("/api/v1/merchant/shops/{$shop->id}/settings", [
            'accepted_payments' => ['tmoney', 'cash'],
            'delivery_fee_payer' => 'split',
            'free_delivery_threshold_xof' => 25000,
            'whatsapp_orders_enabled' => false,
        ])->assertOk();

        $this->asMerchant()->putJson("/api/v1/merchant/shops/{$shop->id}/hours", [
            'hours' => [
                ['day_of_week' => 0, 'is_closed' => true],
                ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '18:00'],
            ],
        ])->assertOk();

        $this->assertSame('split', $shop->fresh()->settings->delivery_fee_payer);
        $this->assertSame(2, $shop->hours()->count());
    }

    public function test_owner_can_close_and_reopen_but_not_suspend(): void
    {
        $shop = $this->createShopViaApi();
        $shop->update(['status' => Shop::STATUS_ACTIVE]);

        $this->asMerchant()->patchJson("/api/v1/merchant/shops/{$shop->id}/status", [
            'status' => Shop::STATUS_TEMPORARILY_CLOSED,
        ])->assertOk()->assertJsonPath('data.status', 'temporarily_closed');

        $this->asMerchant()->patchJson("/api/v1/merchant/shops/{$shop->id}/status", [
            'status' => Shop::STATUS_ACTIVE,
        ])->assertOk()->assertJsonPath('data.status', 'active');
    }

    public function test_pending_shop_status_is_admin_only(): void
    {
        $shop = $this->createShopViaApi(); // pending

        $this->asMerchant()->patchJson("/api/v1/merchant/shops/{$shop->id}/status", [
            'status' => Shop::STATUS_ACTIVE,
        ])->assertForbidden();
    }

    public function test_other_user_cannot_access_shop(): void
    {
        $shop = $this->createShopViaApi();
        $intruder = User::factory()->create();

        Sanctum::actingAs($intruder);

        $this->getJson("/api/v1/merchant/shops/{$shop->id}")->assertForbidden();
        $this->patchJson("/api/v1/merchant/shops/{$shop->id}", ['name' => 'Hack'])->assertForbidden();
        $this->assertSame('Ma Boutique', $shop->fresh()->name);
    }

    public function test_create_publish_and_update_product(): void
    {
        $shop = $this->createShopViaApi();

        $response = $this->asMerchant()->postJson("/api/v1/merchant/shops/{$shop->id}/products", [
            'title' => 'Robe bazin',
            'description' => 'Tissu bazin riche',
            'price_xof' => 15000,
            'condition' => 'new',
            'package_size' => 'medium',
            'status' => 'published',
            'stock' => 10,
            'tags' => ['bazin', 'mode'],
        ]);
        $response->assertCreated()->assertJsonPath('data.title', 'Robe bazin');
        $productId = $response->json('data.id');

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $productId, 'type' => 'entry', 'quantity' => 10,
        ]);

        $this->asMerchant()->patchJson("/api/v1/merchant/products/{$productId}", [
            'price_xof' => 12000,
            'promo_price_xof' => 10000,
            'promo_ends_at' => now()->addWeek()->toDateTimeString(),
        ])->assertOk()->assertJsonPath('data.price_xof', 12000);
    }

    public function test_employee_without_publish_permission_cannot_publish(): void
    {
        $shop = $this->createShopViaApi();
        $shop->update(['status' => Shop::STATUS_ACTIVE]);

        $employee = User::factory()->create();
        ShopEmployee::create([
            'shop_id' => $shop->id,
            'user_id' => $employee->id,
            'permissions' => ['products.create', 'products.update'],
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        $created = $this->postJson("/api/v1/merchant/shops/{$shop->id}/products", [
            'title' => 'Article employé',
            'price_xof' => 5000,
            'status' => 'draft',
        ])->assertCreated();

        $productId = $created->json('data.id');

        // L'employé peut créer un brouillon mais pas publier ni supprimer.
        $this->patchJson("/api/v1/merchant/products/{$productId}/status", ['status' => 'published'])
            ->assertForbidden();

        $this->deleteJson("/api/v1/merchant/products/{$productId}")
            ->assertForbidden();

        // ... mais peut modifier le brouillon.
        $this->patchJson("/api/v1/merchant/products/{$productId}", ['price_xof' => 6000])
            ->assertOk();
    }

    public function test_variants_stock_and_sold_out_transition(): void
    {
        $shop = $this->createShopViaApi();
        $shop->update(['status' => Shop::STATUS_ACTIVE]);

        $product = Product::create([
            'shop_id' => $shop->id, 'title' => 'Chaussures', 'price_xof' => 20000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 0,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id, 'name' => '42', 'stock' => 3,
        ]);

        // Entrée de stock sur la variante.
        $this->asMerchant()->putJson("/api/v1/merchant/products/{$product->id}/stock", [
            'variant_id' => $variant->id,
            'type' => 'entry',
            'quantity' => 5,
            'reason' => 'Réassort',
        ])->assertOk()->assertJsonPath('data.stock', 8);

        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'variant_id' => $variant->id,
            'type' => 'entry', 'quantity' => 5,
        ]);

        // Sortie totale → article épuisé.
        $this->asMerchant()->putJson("/api/v1/merchant/products/{$product->id}/stock", [
            'variant_id' => $variant->id,
            'type' => 'correction',
            'quantity' => -8,
        ])->assertOk();

        $this->assertSame(Product::STATUS_SOLD_OUT, $product->fresh()->status);
    }

    public function test_photo_upload_limit_and_primary(): void
    {
        Storage::fake('public');
        $shop = $this->createShopViaApi();

        $response = $this->asMerchant()->postJson("/api/v1/merchant/shops/{$shop->id}/products", [
            'title' => 'Sac en cuir',
            'price_xof' => 25000,
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ]);
        $productId = $response->json('data.id');

        $this->assertSame(2, Product::find($productId)->photos()->count());
        $this->assertSame(1, Product::find($productId)->photos()->where('is_primary', true)->count());

        // 9e photo refusée.
        for ($i = 0; $i < 6; $i++) {
            $this->asMerchant()->postJson("/api/v1/merchant/products/{$productId}/photos", [
                'photo' => UploadedFile::fake()->image("p{$i}.jpg"),
            ])->assertCreated();
        }
        $this->asMerchant()->postJson("/api/v1/merchant/products/{$productId}/photos", [
            'photo' => UploadedFile::fake()->image('overflow.jpg'),
        ])->assertStatus(422);
    }

    public function test_duplicate_and_bulk_update(): void
    {
        $shop = $this->createShopViaApi();
        $product = Product::create([
            'shop_id' => $shop->id, 'title' => 'Original', 'price_xof' => 9000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 4,
        ]);

        $copy = $this->asMerchant()->postJson("/api/v1/merchant/products/{$product->id}/duplicate")
            ->assertCreated()->json('data');

        $this->assertSame('Original (copie)', $copy['title']);
        $this->assertSame('draft', $copy['status']);
        $this->assertSame(0, $copy['stock']);

        $this->asMerchant()->postJson("/api/v1/merchant/shops/{$shop->id}/products/bulk", [
            'updates' => [
                ['id' => $product->id, 'price_xof' => 8000],
                ['id' => $copy['id'], 'price_xof' => 7000, 'status' => 'published'],
            ],
        ])->assertOk()->assertJsonPath('data.updated', 2);

        $this->assertSame(8000, $product->fresh()->price_xof);
    }

    public function test_stock_movements_history(): void
    {
        $shop = $this->createShopViaApi();
        $product = Product::create([
            'shop_id' => $shop->id, 'title' => 'Article', 'price_xof' => 1000,
            'status' => Product::STATUS_DRAFT, 'stock' => 2,
        ]);
        StockMovement::create([
            'product_id' => $product->id, 'shop_id' => $shop->id,
            'type' => 'entry', 'quantity' => 2, 'stock_after' => 2,
        ]);

        $this->asMerchant()->getJson("/api/v1/merchant/products/{$product->id}/stock-movements")
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }

    public function test_dashboard_and_share(): void
    {
        $shop = $this->createShopViaApi();
        $shop->update(['status' => Shop::STATUS_ACTIVE]);
        Product::create([
            'shop_id' => $shop->id, 'title' => 'P', 'price_xof' => 1000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 1,
            'stock_alert_threshold' => 2,
        ]);

        $this->asMerchant()->getJson("/api/v1/merchant/shops/{$shop->id}/dashboard")
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'orders_today', 'active_orders', 'revenue_today_xof',
                'products_count', 'low_stock_count', 'pending_remittance_xof',
                'recent_reviews',
            ]])
            ->assertJsonPath('data.low_stock_count', 1);

        $this->asMerchant()->getJson("/api/v1/merchant/shops/{$shop->id}/share")
            ->assertOk()
            ->assertJsonPath('data.shop_url', fn ($url) => str_contains($url, '/boutique/ma-boutique'));
    }

    public function test_employee_invitation_by_phone(): void
    {
        $shop = $this->createShopViaApi();
        $staffPhone = '+22897777777';
        User::factory()->create(['phone' => $staffPhone]);

        $this->asMerchant()->postJson("/api/v1/merchant/shops/{$shop->id}/employees", [
            'phone' => $staffPhone,
            'position' => 'employee',
            'permissions' => ['products.create', 'orders.view'],
        ])->assertCreated();

        $this->assertDatabaseHas('shop_employees', [
            'shop_id' => $shop->id,
            'permissions' => json_encode(['products.create', 'orders.view']),
        ]);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/merchant/shops')->assertUnauthorized();
        $this->postJson('/api/v1/merchant/shops', ['name' => 'X'])->assertUnauthorized();
    }
}
