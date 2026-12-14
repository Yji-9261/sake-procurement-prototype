<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SakeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SakeViewTest extends TestCase
{
    public function test_inventory_pages_require_login(): void
    {
        foreach (['/home', '/sakes/create', '/sakes/1/edit', '/sakes/receipt'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_inventory_pages_render_independently(): void
    {
        config(['database.connections.views' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('views');
        $this->artisan('migrate', ['--database' => 'views'])->assertSuccessful();
        $this->seed(SakeSeeder::class);

        $this->actingAs((new User)->forceFill(['id' => 42]));

        foreach ([
            ['/home', 'index', 'inventoryList'],
            ['/sakes/create', 'create', 'arrival'],
            ['/sakes/1/edit', 'edit', 'stockPanel'],
            ['/sakes/receipt', 'receipt', 'camera'],
        ] as [$path, $page, $element]) {
            $response = $this->get($path)->assertOk()->assertViewIs('sakes.'.$page)
                ->assertSee('id="'.$element.'"', false)
                ->assertSee('const initialBook =', false)
                ->assertViewHas('book', function ($book) {
                    $products = $book['products'];

                    return $products->count() === 10
                        && $products[0]['taste'] === '華やか、甘口'
                        && $products[0]['branches'][1]['stock'] === 1
                        && $products[0]['reserve'] === 2
                        && $products[0]['branches'][0]['stock'] === 1
                        && $products[0]['history'][0]->qty === 4
                        && (int) $products[0]['history'][0]->total === 22000
                        && $products[0]['history'][1]->price === 5400
                        && $products[7]['branches'][0]['stock'] === 0
                        && $products[7]['history'][0]->price === 2590
                        && $products[1]['name'] === '田酒'
                        && $products[1]['history'][0]->price === 3200
                        && $products[2]['reserve'] === 3;
                })
                ->assertSee(route('logout'))
                ->assertDontSee('id="loginForm"', false);
            if ($page !== 'index') {
                $response->assertDontSee('id="inventoryList"', false)->assertSee('一覧に戻る');
            }
        }
    }
}
