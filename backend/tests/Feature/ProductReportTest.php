<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_product_report_can_be_hidden_by_admin(): void
    {
        $owner = User::factory()->create();
        $shop = Shop::create([
            'owner_id' => $owner->id,
            'name' => 'Boutique signalement',
            'slug' => 'boutique-signalement-'.uniqid(),
            'status' => Shop::STATUS_ACTIVE,
        ]);
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-signalement', 'is_active' => true]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'title' => 'Produit signalé',
            'description' => 'Article à vérifier',
            'price_xof' => 10000,
            'condition' => 'new',
            'package_size' => 'small',
            'status' => Product::STATUS_PUBLISHED,
            'stock' => 5,
            'is_featured' => false,
        ]);

        $reporter = User::factory()->create();
        $reporter->roles()->attach((int) Role::where('slug', 'client')->value('id'));
        Sanctum::actingAs($reporter);

        $this->postJson("/api/v1/catalog/products/{$product->id}/report", [
            'reason' => 'Article contrefait',
            'description' => 'Description inventée',
        ])
            ->assertCreated()
            ->assertJsonPath('data.message', 'Signalement enregistré.');

        $admin = User::factory()->create();
        $admin->roles()->attach((int) Role::where('slug', 'admin')->value('id'));
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/signalements')->assertOk();
        $report = $response->json('data.0');

        $this->assertNotNull($report);
        $this->assertSame('product', $report['target_type']);
        $this->assertNotNull($report['target']);

        $this->postJson("/api/v1/admin/signalements/{$report['id']}/action", ['action' => 'hide'])
            ->assertOk();

        $this->assertSame('hidden', $product->fresh()->status);
    }
}