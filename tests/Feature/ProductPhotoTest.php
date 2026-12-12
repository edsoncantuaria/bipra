<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_saves_replaces_and_removes_product_photo(): void
    {
        Storage::fake('public');
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono',
            'email' => 'dono@loja.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);
        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Café coado',
            'price_cents' => 650,
            'stock_qty' => 10,
            'min_stock_qty' => 2,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('products.photo', $product), [
                'photo' => $this->pngUpload(),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertNotNull($product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);
        $this->assertNotNull($product->photoUrl());

        $this->actingAs($owner)
            ->post(route('products.photo', $product), ['photo_remove' => '1'])
            ->assertRedirect();
        $this->assertNull($product->refresh()->photo_path);
    }

    private function pngUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'foto').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII='));

        return new UploadedFile($path, 'cafe.png', 'image/png', null, true);
    }

    public function test_product_photo_rejects_non_image(): void
    {
        Storage::fake('public');
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono',
            'email' => 'dono@loja.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);
        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Café coado',
            'price_cents' => 650,
            'stock_qty' => 10,
            'min_stock_qty' => 2,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('products.photo', $product), [
                'photo' => UploadedFile::fake()->create('disfarcado.jpg', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('photo');
        $this->assertNull($product->refresh()->photo_path);
    }
}
