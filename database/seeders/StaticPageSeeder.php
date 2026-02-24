<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StaticPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

        public function run()
    {
        DB::table('static_pages')->insert([
            [
                'slug' => 'terms-of-service',
                'name' => json_encode([
                    'en' => 'Terms of Service',
                    'ar' => 'شروط الخدمة',
                ]),                'title' => json_encode([
                    'en' => 'Terms of Service',
                    'ar' => 'شروط الخدمة',
                ]),
                'content' => json_encode([
                    'en' => 'This is the English Terms of Service.',
                    'ar' => 'هذه هي شروط الخدمة باللغة العربية.',
                ]),
                'status'=>true ,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'privacy-policy',
                'name' => json_encode([
                    'en' => 'Privacy Policy',
                    'ar' => 'سياسة الخصوصية',
                ]),                'title' => json_encode([
                    'en' => 'Privacy Policy',
                    'ar' => 'سياسة الخصوصية',
                ]),
                'content' => json_encode([
                    'en' => 'This is the English Privacy Policy.',
                    'ar' => 'هذه هي سياسة الخصوصية باللغة العربية.',
                ]),
                'status'=>true ,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [

                'slug' => 'about-cashtics',
                'name'=>json_encode([
                    'en' => 'About Cashtics',
                    'ar'=>'عن كاش تيكس',
                ]),
                'title' => json_encode([
                    'en' => 'Our Story, Your Opportunity',
                    'ar' => 'قصتنا، فرصتك',
                ]),
                'content' => json_encode([
                    'en' => ' Cashtics is a micro-task earning platform that makes it easy for anyone to turn simple online actions into real money. From liking posts on Facebook, engaging on Snapchat, to watching YouTube videos — every click brings you closer to your next reward.
                                We believe in creating a fun, fast, and secure way for users to earn online while helping brands grow their reach. With Cashtics, your time and interactions are always valued
                                Start Earning Today.',
                    'ar' => 'كاشتيكس منصة لكسب المال عبر المهام الصغيرة، تُسهّل على أي شخص تحويل نشاطاته البسيطة على الإنترنت إلى أموال حقيقية.
                     من الإعجاب بمنشورات فيسبوك، إلى التفاعل على سناب شات، إلى مشاهدة فيديوهات يوتيوب، كل نقرة تُقرّبك من مكافأتك التالية.
                        نؤمن بتوفير طريقة ممتعة وسريعة
                         وآمنة للمستخدمين لكسب المال عبر الإنترنت، مع مساعدة العلامات التجارية على توسيع نطاقها.
                         مع كاشتيكس،
                         وقتك وتفاعلاتك دائمًا محل تقدير.
                        ابدأ الربح اليوم.',
                ]),
                'status'=>true ,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'home',
                'name'=> json_encode([
                    'en'=>'Home',
                    'ar'=>'الهوم'
                ]),
                'title' => json_encode([
                    'en' => 'Turn Your Social Media Actions into Real Cash with Cashtics!',
                    'ar' => 'حوّل أنشطتك على وسائل التواصل الاجتماعي إلى أموال حقيقية مع Cashtics!',
                ]),
                'content' => json_encode([
                    'en' => 'Get paid for simple online tasks like likes, shares & comments. Fast, easy, and fun—turn your daily clicks into real cash today!
                             Start Earning Today',
                    'ar' => 'اربح المال مقابل مهام بسيطة على الإنترنت، مثل الإعجابات والمشاركات والتعليقات. سريع، سهل، وممتع - حوّل نقراتك اليومية إلى أموال حقيقية اليوم!
ابدأ بالربح اليوم                             ',
                ]),
                'status'=>true ,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'how-works',
                'name'=> json_encode([
                    'en'=>'How works',
                    'ar'=>'كيف يعمل'
                ]),
                'title' => json_encode([
                    'en' => 'how cashtics works',
                    'ar' => 'كيف يعمل الكاشتيكس',
                ]),
                'content' => json_encode([
                    'en' => 'Earning with Cashtics is simple and fun. Just sign up, complete quick social media tasks, and withdraw your rewards — all in a few easy steps.
                            Select Your Task Submit the Order Earn Money Browse a variety of simple tasks like likes, views, and shares — pick the one you prefer.
                            Complete the task and submit proof in just a few clicks.
                            Get rewarded instantly for every task you finish.',
                    'ar' => 'الربح مع كاشتيكس بسيط وممتع. ما عليك سوى التسجيل، وإكمال مهام سريعة على مواقع التواصل الاجتماعي، واسحب مكافآتك - كل ذلك بخطوات بسيطة.
                            اختر مهمتك، أرسل الطلب، اربح المال، تصفح مجموعة متنوعة من المهام البسيطة مثل الإعجابات والمشاهدات والمشاركات -
                             اختر ما يناسبك.
                            أكمل المهمة وأرسل إثباتًا ببضع نقرات فقط.
                            احصل على مكافأة فورية مقابل كل مهمة تُنجزها.',
                ]),
                'status'=>true ,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }

}
