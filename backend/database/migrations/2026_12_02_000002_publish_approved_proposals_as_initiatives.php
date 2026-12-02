<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $images = [
            'improvement' => 'roads',
            'lighting' => 'lighting',
            'transport' => 'roads',
            'care' => 'people',
        ];

        DB::table('proposals')
            ->where('status', 'approved')
            ->orderBy('id')
            ->get()
            ->each(function (object $proposal) use ($images): void {
                $slug = 'proposal-'.$proposal->id.'-'.(Str::limit(Str::slug($proposal->title), 200, '') ?: 'initiative');

                if (DB::table('initiatives')->where('slug', $slug)->exists()) {
                    return;
                }

                $summary = Str::limit(Str::squish($proposal->body), 255);
                $now = now();

                DB::table('initiatives')->insert([
                    'slug' => $slug,
                    'title_ru' => $proposal->title,
                    'title_sah' => $proposal->title,
                    'summary_ru' => $summary,
                    'summary_sah' => $summary,
                    'image' => $images[$proposal->category] ?? 'lighting',
                    'status' => 'active',
                    'featured' => false,
                    'support_count' => 0,
                    'against_count' => 0,
                    'abstain_count' => 0,
                    'district_id' => $proposal->district_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        // Keep published initiatives and ballots when rolling back.
    }
};
