<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PublicInformationSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'privacy' => ['Privacy', 'গোপনীয়তা',
                'We use the information you provide to review membership applications, administer member accounts, respond to enquiries and record donations. Membership records can include contact details, date of birth, addresses and optional identity information. Access is restricted by staff permissions. Checkout is provided by Texon Pay through EPS; payment details are entered on their checkout, and we retain payment references and donation records. Contact us using the contact form for questions or requests about your information.',
                'সদস্যপদের আবেদন পর্যালোচনা, সদস্যের হিসাব পরিচালনা, প্রশ্নের উত্তর এবং অনুদানের রেকর্ড রাখতে আপনার দেওয়া তথ্য ব্যবহার করা হয়। সদস্যপদের তথ্যে যোগাযোগের তথ্য, জন্মতারিখ, ঠিকানা ও ঐচ্ছিক পরিচয়সংক্রান্ত তথ্য থাকতে পারে। অনুমোদিত কর্মীরাই এসব তথ্য দেখতে পারেন। Texon Pay ও EPS-এর মাধ্যমে অর্থ পরিশোধ হয়; অর্থ পরিশোধের তথ্য তাদের চেকআউটে দেওয়া হয় এবং আমরা অনুদান ও লেনদেনের রেফারেন্স সংরক্ষণ করি। আপনার তথ্য সম্পর্কে প্রশ্ন বা অনুরোধের জন্য যোগাযোগ ফর্ম ব্যবহার করুন।'],
            'terms' => ['Terms of use', 'ব্যবহারের শর্ত',
                'Provide accurate information when applying for membership or making a donation. Membership requires review and approval. A submitted pledge is not a completed payment. A donation is recorded as paid only after verification by the payment provider. Keep account passwords and private receipt links secure. Contact the foundation through the contact form if you notice an incorrect record or need assistance.',
                'সদস্যপদের আবেদন বা অনুদানের সময় সঠিক তথ্য দিন। সদস্যপদ পর্যালোচনা ও অনুমোদনসাপেক্ষ। দানের অঙ্গীকার জমা দেওয়া অর্থ পরিশোধ সম্পন্ন হওয়া নয়। পেমেন্ট প্রদানকারীর যাচাইয়ের পর অনুদান পরিশোধিত হিসেবে রেকর্ড হয়। পাসওয়ার্ড ও ব্যক্তিগত রসিদের লিংক নিরাপদ রাখুন। কোনো রেকর্ড ভুল মনে হলে বা সহায়তা প্রয়োজন হলে যোগাযোগ ফর্ম ব্যবহার করুন।'],
            'refunds' => ['Donation and refund information', 'অনুদান ও অর্থ ফেরতের তথ্য',
                'For a duplicate or incorrect payment, contact the foundation through the contact form and provide the donation reference and payment transaction reference. Do not send passwords, OTPs or full card details. Requests are reviewed by the foundation. Approved refunds are requested through Texon Pay and reviewed and processed through its finance team and EPS to the original payment method. A submitted request is not confirmation of a completed refund. Ask us for the status of your request.',
                'একই অনুদানের জন্য একাধিকবার বা ভুল অর্থ পরিশোধ হলে যোগাযোগ ফর্মে অনুদানের রেফারেন্স ও পেমেন্ট লেনদেনের রেফারেন্স দিন। পাসওয়ার্ড, ওটিপি বা কার্ডের সম্পূর্ণ তথ্য পাঠাবেন না। ফাউন্ডেশন অনুরোধ পর্যালোচনা করবে। অনুমোদিত অর্থ ফেরত Texon Pay-এর মাধ্যমে অনুরোধ করা হয় এবং তাদের অর্থ বিভাগ ও EPS-এর মাধ্যমে মূল পেমেন্ট পদ্ধতিতে প্রক্রিয়াকরণ হয়। অনুরোধ জমা দেওয়া অর্থ ফেরত সম্পন্ন হওয়ার নিশ্চয়তা নয়। অনুরোধের অবস্থা জানতে আমাদের সঙ্গে যোগাযোগ করুন।'],
        ];
        foreach ($pages as $slug => [$titleEn, $titleBn, $bodyEn, $bodyBn]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title_en' => $titleEn, 'title_bn' => $titleBn, 'body_en' => $bodyEn, 'body_bn' => $bodyBn, 'status' => PageStatus::Published,
            ]);
        }
    }
}
