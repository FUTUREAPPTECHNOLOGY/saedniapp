<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $korean = DB::table('manufacturer_origins')
            ->where('name->en', 'Korean')
            ->first();

        if ($korean) {
            DB::table('manufacturer_origins')
                ->where('id', $korean->id)
                ->update([
                    'name'       => json_encode(['ar' => 'ياباني / كوري', 'en' => 'Japanese / Korean'], JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        } else {
            $this->insertOriginIfMissing(['ar' => 'ياباني / كوري', 'en' => 'Japanese / Korean']);
        }

        $this->insertOriginIfMissing(['ar' => 'أوروبي', 'en' => 'European']);
    }

    public function down(): void
    {
        $japaneseKorean = DB::table('manufacturer_origins')
            ->where('name->en', 'Japanese / Korean')
            ->first();

        if ($japaneseKorean) {
            DB::table('manufacturer_origins')
                ->where('id', $japaneseKorean->id)
                ->update([
                    'name'       => json_encode(['ar' => 'كوري', 'en' => 'Korean'], JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }

        DB::table('manufacturer_origins')
            ->where('name->en', 'European')
            ->delete();
    }

    private function insertOriginIfMissing(array $name): void
    {
        $exists = DB::table('manufacturer_origins')
            ->where('name->en', $name['en'])
            ->exists();

        if (!$exists) {
            DB::table('manufacturer_origins')->insert([
                'name'       => json_encode($name, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
