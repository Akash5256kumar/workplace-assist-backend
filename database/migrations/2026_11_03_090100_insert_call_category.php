<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The one-tap bell ("call me to my cabin") needs its category. The pilot
     * server only runs migrations, not seeders, so it is inserted here.
     */
    public function up(): void
    {
        if (DB::table('request_categories')->where('icon_key', 'call')->exists()) {
            return;
        }

        DB::table('request_categories')->insert([
            'icon_key' => 'call',
            'name' => json_encode(['en' => 'Call to cabin', 'bn' => 'কেবিনে ডাকছেন', 'hi' => 'केबिन में बुला रहे हैं'], JSON_UNESCAPED_UNICODE),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Removes the category only while no request uses it.
     */
    public function down(): void
    {
        $id = DB::table('request_categories')->where('icon_key', 'call')->value('id');
        if ($id !== null && ! DB::table('requests')->where('category_id', $id)->exists()) {
            DB::table('request_categories')->delete($id);
        }
    }
};
