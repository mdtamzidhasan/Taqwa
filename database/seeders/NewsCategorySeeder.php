<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;

class NewsCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_bn' => 'ঘোষণা', 'name_en' => 'Announcements', 'slug' => 'announcements', 'sort_order' => 1],
            ['name_bn' => 'অনুষ্ঠান', 'name_en' => 'Events', 'slug' => 'events', 'sort_order' => 2],
            ['name_bn' => 'সাফল্যের গল্প', 'name_en' => 'Success Stories', 'slug' => 'success-stories', 'sort_order' => 3],
            ['name_bn' => 'প্রেস বিজ্ঞপ্তি', 'name_en' => 'Press Releases', 'slug' => 'press-releases', 'sort_order' => 4],
        ];

        foreach ($categories as $category) {
            NewsCategory::firstOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
