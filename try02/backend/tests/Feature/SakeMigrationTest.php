<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SakeMigrationTest extends TestCase
{
    public function test_only_diagram_tables_are_created_and_can_be_rolled_back(): void
    {
        config(['database.connections.diagram' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('diagram');
        $options = ['--database' => 'diagram'];
        $this->artisan('migrate', $options)->assertSuccessful();
        $this->assertEqualsCanonicalizing([
            'migrations', 'users', 'stores', 'arrival_receipts',
            'sw_areas', 'sw_breweries', 'sw_brands', 'sw_flavor_tags', 'sw_brand_flavor',
            'sake_brands', 'sake_purchases', 'store_menus', 'store_menu_items',
            'customers', 'cards', 'drink_histories',
        ], Schema::getTableListing(null, false));
        $this->assertFalse(Schema::hasView('store_sale_statuses'));
        $diagram = file_get_contents(dirname(base_path()).'/docs/database/er.md');
        preg_match_all('/^    (\w+) \{\n([^}]+)    \}/m', $diagram, $entities, PREG_SET_ORDER);
        $this->assertCount(15, $entities);
        foreach ($entities as [, $table, $definition]) {
            preg_match_all('/^        \w+ (\w+)/m', $definition, $columns);
            $this->assertEqualsCanonicalizing($columns[1], Schema::getColumnListing($table), $table);
        }
        $this->artisan('migrate:rollback', $options)->assertSuccessful();
        $this->assertSame(['migrations'], Schema::getTableListing(null, false));
        $this->assertFalse(Schema::hasView('store_sale_statuses'));
        $this->artisan('migrate', $options)->assertSuccessful();
    }
}
