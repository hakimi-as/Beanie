<?php

namespace Database\Seeders;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run()
    {
        // HOT drinks
        Product::create(['name' => 'Americano',         'desc' => 'Our classic, smooth, black coffee.',                  'price' => 6.00,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/americano.jpg']);
        Product::create(['name' => 'Espresso',          'desc' => 'Strong, rich, and bold espresso shot.',               'price' => 6.00,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/espresso.jpg']);
        Product::create(['name' => 'Latte',             'desc' => 'Smooth espresso with steamed milk and foam.',         'price' => 8.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/latte.jpg']);
        Product::create(['name' => 'Cappuccino',        'desc' => 'Espresso with steamed milk and thick foam.',          'price' => 8.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/cappuccino.jpg']);
        Product::create(['name' => 'Mocha',             'desc' => 'Chocolate-flavored variant of a latte.',              'price' => 9.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/mocha.jpg']);
        Product::create(['name' => 'Flat White',        'desc' => 'Espresso with steamed milk but no foam.',             'price' => 6.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/flat_white.jpg']);
        Product::create(['name' => 'Macchiato',         'desc' => 'Espresso with a small amount of foam.',               'price' => 9.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/macchiato.jpg']);
        Product::create(['name' => 'Chai Latte',        'desc' => 'Spiced tea latte with steamed milk.',                 'price' => 9.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/cappuccino.jpg']);
        Product::create(['name' => 'Caramel Macchiato', 'desc' => 'Espresso with caramel and milk.',                     'price' => 9.50,  'quantity' => 20, 'category' => 'hot',     'img' => 'images/latte.jpg']);
        Product::create(['name' => 'Vanilla Latte',     'desc' => 'Latte with vanilla syrup.',                           'price' => 10.50, 'quantity' => 20, 'category' => 'hot',     'img' => 'images/flat_white.jpg']);

        // COLD drinks
        Product::create(['name' => 'Iced Coffee',       'desc' => 'Cold brewed coffee with ice.',                        'price' => 6.50,  'quantity' => 20, 'category' => 'cold',    'img' => 'images/iced_coffee.jpg']);
        Product::create(['name' => 'Cold Brew',         'desc' => 'Slow-steeped cold brewed coffee.',                    'price' => 6.00,  'quantity' => 20, 'category' => 'cold',    'img' => 'images/iced_coffee.jpg']);

        // SPECIAL drinks
        Product::create(['name' => 'Affogato',          'desc' => 'Espresso poured over vanilla ice cream.',             'price' => 10.90, 'quantity' => 20, 'category' => 'special', 'img' => 'images/espresso.jpg']);
        Product::create(['name' => 'Matcha Latte',      'desc' => 'Green tea latte made from matcha powder.',            'price' => 9.50,  'quantity' => 20, 'category' => 'special', 'img' => 'images/matcha_latte.jpg']);
        Product::create(['name' => 'Hot Chocolate',     'desc' => 'Rich and creamy hot chocolate.',                      'price' => 12.90, 'quantity' => 20, 'category' => 'special', 'img' => 'images/mocha.jpg']);
    }
}
