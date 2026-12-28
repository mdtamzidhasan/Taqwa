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
                'body_bn' => 'তাকওয়া ওয়েলফেয়ার ফাউন্ডেশন বাংলাদেশ ভিত্তিক একটি ইসলামিক কল্যাণ ও দান প্ল্যাটফর্ম। সদস্যরা অনলাইনে আবেদন করতে, আবেদনের অবস্থা জানতে এবং যাচাইকৃত অনুদানের রেকর্ড দেখতে পারেন। আমাদের কার্যক্রম সম্পর্কে জানতে যোগাযোগ ফর্ম ব্যবহার করুন।',
                'body_en' => 'Taqwa Welfare Foundation is a Bangladesh-based Islamic welfare and donation platform. Members can apply online, follow their application status and view verified donation records. Use our contact form to ask about our activities.',
                'status' => PageStatus::Published,
            ]
        );
    }
}
