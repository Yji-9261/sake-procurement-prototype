<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // migrate:fresh で残った同名ビューも最新の定義に置き換える。
        DB::statement('DROP VIEW IF EXISTS store_sale_statuses');
        DB::statement(<<<'SQL'
            CREATE VIEW store_sale_statuses AS
            SELECT b.id AS sake_brand_id, s.id AS store_id,
                CASE WHEN local_stock.quantity > 0 THEN '販売中'
                     WHEN EXISTS (
                         SELECT 1 FROM sake_stores a JOIN stores t ON t.id = a.store_id
                         WHERE a.sake_brand_id = b.id AND t.type = 1 AND a.quantity > 0
                     ) THEN '入荷予定'
                     ELSE '販売終了' END AS sale_status
            FROM sake_brands b CROSS JOIN stores s
            LEFT JOIN sake_stores local_stock ON local_stock.sake_brand_id = b.id AND local_stock.store_id = s.id
            WHERE s.type = 0 AND b.deleted_at IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS store_sale_statuses');
    }
};
