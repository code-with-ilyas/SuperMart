<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function idxUser(Tenant $tenant): User
{
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $branch->id,
        'name' => 'Index Admin',
        'email' => 'idx-'.uniqid().'@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
}

test('products index paginates 100 per page and page 2 serial starts at 101', function () {
    $tenant = Tenant::create([
        'name' => 'Index Mart',
        'slug' => 'index-mart-'.uniqid(),
        'is_active' => true,
    ]);
    $user = idxUser($tenant);

    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-'.uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $rows = [];
    for ($i = 1; $i <= 105; $i++) {
        $rows[] = [
            'tenant_id' => $tenant->id,
            'name' => 'Product '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'sku' => 'IDX-SKU-'.$i,
            'barcode' => '890000000'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'price' => 100,
            'selling_price' => 100,
            'cost_price' => 50,
            'status' => 1,
            'created_at' => now()->subMinutes(200 - $i),
            'updated_at' => now(),
        ];
    }
    Product::insert($rows);

    $page1 = $this->actingAs($user)->get(route('products.index'));
    $page1->assertOk();
    expect($page1->viewData('products')->perPage())->toBe(100)
        ->and($page1->viewData('products')->count())->toBe(100)
        ->and($page1->viewData('products')->firstItem())->toBe(1);

    $page2 = $this->actingAs($user)->get(route('products.index', ['page' => 2]));
    $page2->assertOk();
    expect($page2->viewData('products')->count())->toBe(5)
        ->and($page2->viewData('products')->firstItem())->toBe(101);
    $page2->assertSee('101', false);
});

test('products live search finds by name and by scanned barcode', function () {
    $tenant = Tenant::create([
        'name' => 'Search Mart',
        'slug' => 'search-mart-'.Str::lower(uniqid()),
        'is_active' => true,
    ]);
    $user = idxUser($tenant);

    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-'.uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    foreach ([['Kaju Premium', '111222333'], ['Badam Gold', '444555666']] as [$name, $barcode]) {
        $product = new Product([
            'name' => $name,
            'sku' => 'SKU-'.uniqid(),
            'barcode' => $barcode,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'price' => 500,
            'selling_price' => 500,
            'cost_price' => 300,
            'status' => 1,
        ]);
        $product->tenant_id = $tenant->id;
        $product->save();
    }

    $this->actingAs($user)->get(route('products.index', ['search' => 'Kaju']))
        ->assertOk()->assertSee('Kaju')->assertDontSee('Badam');

    // Barcode scanner types the full code then Enter.
    $this->actingAs($user)->get(route('products.index', ['search' => '444555666']))
        ->assertOk()->assertSee('Badam')->assertDontSee('Kaju');
});

test('every index list paginates 100 and layout has live search', function () {
    $controllers = collect(glob(app_path('Http/Controllers/**/*.php')))
        ->merge(glob(app_path('Http/Controllers/*.php')));

    foreach ($controllers as $file) {
        $code = file_get_contents($file);
        expect(preg_match_all('/->paginate\((\d+)\)/', $code, $m))->toBeGreaterThanOrEqual(0);
        foreach ($m[1] as $perPage) {
            expect((int) $perPage)->toBe(100, basename($file)." paginates {$perPage}, expected 100");
        }
        expect($code)->not->toMatch("/get\\('per_page', (?!100\\))/");
    }

    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    expect($layout)->toContain('data-live-search')
        ->toContain('Search by name, SKU or scan barcode')
        ->toContain("next.delete('page')");

    // Serial numbers continue across pages (page 2 starts at 101).
    foreach (glob(resource_path('views/**/index.blade.php')) as $view) {
        expect(file_get_contents($view))->not->toContain('$loop->iteration');
    }
});
