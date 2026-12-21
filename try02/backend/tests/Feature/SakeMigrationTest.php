<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SakeMigrationTest extends TestCase
{
    public function test_only_diagram_tables_and_view_are_created_and_can_be_rolled_back(): void
    {
        config(['database.connections.diagram' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('diagram');
        DB::statement('CREATE VIEW store_sale_statuses AS SELECT 1 AS stale');
        $options = ['--database' => 'diagram'];
        $this->artisan('migrate', $options)->assertSuccessful();
        $this->assertEqualsCanonicalizing([
            'migrations', 'users', 'stores', 'arrival_receipts',
            'sw_areas', 'sw_breweries', 'sw_brands', 'sw_flavor_tags', 'sw_brand_flavor',
            'sake_brands', 'sake_menus', 'sake_purchases', 'sake_stores',
            'customers', 'cards', 'drink_histories',
        ], Schema::getTableListing(null, false));
        $this->assertTrue(Schema::hasView('store_sale_statuses'));
        $this->assertSame([], DB::table('store_sale_statuses')->pluck('sale_status')->all());
        $this->artisan('migrate:rollback', $options)->assertSuccessful();
        $this->assertSame(['migrations'], Schema::getTableListing(null, false));
        $this->assertFalse(Schema::hasView('store_sale_statuses'));
        $this->artisan('migrate', $options)->assertSuccessful();
    }
}
