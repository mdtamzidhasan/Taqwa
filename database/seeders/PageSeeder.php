<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(
            ['slug' => 'about'],
            [
                'title_bn' => 'তাকওয়া সম্পর্কে',
                'title_en' => 'About Taqwa',
                'body_bn' => 'তাকওয়া ওয়েলফেয়ার ফাউন্ডেশন বাংলাদেশ ভিত্তিক একটি ইসলামিক কল্যাণ ও দান প্ল্যাটফর্ম। এই পাতার বিস্তারিত বিষয়বস্তু শীঘ্রই যোগ করা হবে।',
                'body_en' => 'Taqwa Welfare Foundation is a Bangladesh-based Islamic welfare and donation platform. Detailed content for this page will be added soon.',
                'status' => PageStatus::Published,
            ]
        );
    }
}
