<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faqs = [
            [
                'question' => [
                    'en' => 'What is Cashtics?',
                    'ar' => 'ما هو كاشتيكس؟'
                ],
                'answer' => [
                    'en' => 'Cashtics is a platform that connects brands with social media influencers for promotional campaigns and sponsored content.',
                    'ar' => 'كاشتيكس هي منصة تربط العلامات التجارية بمؤثري وسائل التواصل الاجتماعي للحملات الترويجية والمحتوى المدعوم.'
                ],
                'status' => true,
            ],
            [
                'question' => [
                    'en' => 'How do I sign up as an influencer?',
                    'ar' => 'كيف يمكنني التسجيل كمؤثر؟'
                ],
                'answer' => [
                    'en' => 'To sign up as an influencer, create an account, complete your profile with your social media accounts and audience demographics, and wait for approval from our team.',
                    'ar' => 'للتسجيل كمؤثر، قم بإنشاء حساب، وأكمل ملفك الشخصي بحسابات وسائل التواصل الاجتماعي الخاصة بك وديموغرافيات الجمهور، وانتظر الموافقة من فريقنا.'
                ],
                'status' => true,
            ],
            [
                'question' => [
                    'en' => 'How do payments work?',
                    'ar' => 'كيف تعمل المدفوعات؟'
                ],
                'answer' => [
                    'en' => 'Payments are processed through our secure platform. Brands pay upfront, and funds are released to influencers once the campaign is successfully completed and approved.',
                    'ar' => 'تتم معالجة المدفوعات من خلال منصتنا الآمنة. تدفع العلامات التجارية مقدمًا، ويتم إطلاق الأموال للمؤثرين بمجرد اكتمال الحملة بنجاح والموافقة عليها.'
                ],
                'status' => true,
            ],
            [
                'question' => [
                    'en' => 'What types of social media platforms are supported?',
                    'ar' => 'ما هي أنواع منصات وسائل التواصل الاجتماعي المدعومة؟'
                ],
                'answer' => [
                    'en' => 'We currently support Instagram, TikTok, YouTube, Twitter, and Facebook. We plan to add more platforms in the future.',
                    'ar' => 'نحن ندعم حاليًا انستغرام، تيك توك، يوتيوب، تويتر، وفيسبوك. نخطط لإضافة المزيد من المنصات في المستقبل.'
                ],
                'status' => true,
            ],
            [
                'question' => [
                    'en' => 'How long does it take to complete a task?',
                    'ar' => 'كم من الوقت يستغرق إكمال المهمة؟'
                ],
                'answer' => [
                    'en' => 'Task completion time varies depending on the complexity and requirements. Each task has a specified delivery time that the influencer agrees to when accepting the task.',
                    'ar' => 'يختلف وقت إكمال المهمة حسب التعقيد والمتطلبات. كل مهمة لها وقت تسليم محدد يوافق عليه المؤثر عند قبول المهمة.'
                ],
                'status' => true,
            ],
            [
                'question' => [
                    'en' => 'Can I withdraw my earnings to my bank account?',
                    'ar' => 'هل يمكنني سحب أرباحي إلى حسابي المصرفي؟'
                ],
                'answer' => [
                    'en' => 'Yes, you can withdraw your earnings through various methods including bank transfers, PayPal, and cryptocurrency options. Minimum withdrawal amounts and processing times vary by method.',
                    'ar' => 'نعم، يمكنك سحب أرباحك من خلال طرق مختلفة بما في ذلك التحويلات المصرفية، باي بال، وخيارات العملات المشفرة. تختلف الحد الأدنى لمبالغ السحب وأوقات المعالجة حسب الطريقة.'
                ],
                'status' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::create($faq);
        }
    }
}