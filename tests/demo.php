<?php

/**
 * A made-up product and admins for the browser test, in a fresh Bagisto:
 *   php tests/demo.php /path/to/bagisto
 */

use Illuminate\Contracts\Console\Kernel;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

$shop = rtrim($argv[1], '/');
require $shop.'/vendor/autoload.php';
(require $shop.'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

$user = fn (string $name, int $role) => Admin::query()->updateOrCreate(
    ['email' => $name.'@example.com'],
    ['name' => ucfirst($name), 'password' => bcrypt('Automatio-demo-1'), 'status' => 1, 'role_id' => $role]
);
$role = fn (string $name, array $permissions) => Role::query()->updateOrCreate(
    ['name' => $name],
    ['description' => 'Demo', 'permission_type' => 'custom', 'permissions' => $permissions]
)->id;

$user('admin', Role::query()->where('permission_type', 'all')->value('id'));
$products = ['dashboard', 'catalog', 'catalog.products', 'catalog.products.edit'];
$user('editor', $role('Editor', [...$products, 'automatio']));
$user('reader', $role('Reader', $products));

$product = Product::query()->where('sku', 'kettle-demo')->first()
    ?? app(ProductRepository::class)->create(['type' => 'simple', 'attribute_family_id' => 1, 'sku' => 'kettle-demo']);

app(ProductRepository::class)->update([
    'channel' => core()->getDefaultChannelCode(), 'locale' => 'en', 'sku' => 'kettle-demo', 'name' => 'Electric Kettle Demo 1.7 L',
    'url_key' => 'electric-kettle-demo', 'short_description' => '<p>A kettle.</p>', 'description' => '<p>Boils 1.7 litres.</p>',
    'price' => 39, 'weight' => 1, 'status' => 1, 'visible_individually' => 1, 'guest_checkout' => 1,
], $product->id);

echo 'product: '.$product->id."\n";
