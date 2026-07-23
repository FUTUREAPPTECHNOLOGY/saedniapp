<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class LegalPagesSeeder extends Seeder
{
    public function run(): void
    {
        $termsAr = <<<'HTML'
<p>باستخدامك لتطبيق "ساعدني" أو الاشتراك في أي من باقاتنا السنوية، فإنك توافق تماماً على الالتزام بالشروط والأحكام التالية، والتي تحكم العلاقة القانونية بين المشترك ومركز الصيانة المعتمد.</p>

<h2>1. شروط الحساب والتسجيل</h2>
<ul>
<li>يجب ألا يقل عمر المستخدم عن 18 عاماً لإنشاء حساب وطلب خدمات الصيانة.</li>
<li>يلتزم المستخدم بتقديم معلومات صحيحة ودقيقة تماماً حول نوع السيارة وحالتها الفنية وقت التسجيل.</li>
</ul>

<h2>2. اشتراكات الباقات وتغيير الأسعار</h2>
<ul>
<li>تتوفر الاشتراكات السنوية عبر باقتين (الباقة التجارية والباقة الأصلية).</li>
<li>الأسعار الموضحة في المنصات هي أسعار أساسية تقريبية وتبدأ من الحد المعلن، وتختلف القيمة النهائية بدقة حسب صناعة ونوع المركبة وطرازها وسنة صنعها (حيث تختلف تكلفة قطع الغيار بين المركبات الصينية، الأمريكية، والألمانية).</li>
<li>يلتزم العميل بدفع الفروقات السعرية إن وُجدت بناءً على تقرير الفحص الفني المعتمد لنوع سيارته.</li>
</ul>

<h2>3. سياسة رحلة التفعيل الذكية</h2>
<ul>
<li>التفعيل الفوري: يبدأ بسريان الخدمة مباشرة بعد إجراء الفحص الشامل الأولي للمركبة من قِبل مهندسينا للتأكد من سلامتها.</li>
<li>التفعيل المؤجل: يتيح للعميل تأجيل تفعيل المزايا لفترة انتظار تصل إلى (60 يوماً)، ولا يحق للعميل طوال فترة الانتظار المطالبة بأي أعمال صيانة أو قطع غيار مجانية إلا بعد انقضاء هذه المدة وسريان الباقة رسمياً.</li>
</ul>

<h2>4. الضمان وقطع الغيار</h2>
<ul>
<li>يضمن المركز أن كافة قطع الغيار المستخدمة في "الباقة الأصلية" هي قطع أصلية 100% مستوردة من الوكيل المعتمد.</li>
<li>يضمن المركز أن القطع المستخدمة في "الباقة التجارية" هي قطع غيار معتمدة، ومطابقة للمواصفات والمقاييس، وتأتي مع ضمان محدد على العيوب المصنعية وأعمال الصيانة.</li>
<li>لا يغطي الضمان الأعطال الناتجة عن سوء الاستخدام البشري، الحوادث المرورية، الكوارث الطبيعية، أو أي صيانة خارجية تتم خارج مركزنا المعتمد أثناء فترة الاشتراك.</li>
</ul>

<h2>5. إلغاء الاشتراك واسترداد الأموال</h2>
<ul>
<li>يحق للعميل إلغاء الاشتراك واسترداد القيمة خلال المدة النظامية المحددة (مثلاً 14 يوماً من تاريخ الاشتراك) بشرط عدم الاستفادة من أي خدمة صيانة، أو فحص، أو سحب مركبة، ويتم خصم الرسوم الإدارية والبنكية المقررة.</li>
</ul>

<h2>6. القانون الواجب التطبيق</h2>
<ul>
<li>تخضع هذه الشروط والأحكام وتُفسر وفقاً للأنظمة والقوانين السارية في المملكة العربية السعودية، وتختص المحاكم بمدينة الرياض بالفصل في أي نزاع قد ينشأ عنها.</li>
</ul>
HTML;

        $termsEn = <<<'HTML'
<p>By using the "Saedni" application or subscribing to any of our annual packages, you fully agree to be bound by the following terms and conditions, which govern the legal relationship between the subscriber and the certified maintenance center.</p>

<h2>1. Account &amp; Registration Terms</h2>
<ul>
<li>The user must be at least 18 years old to create an account and request maintenance services.</li>
<li>The user must provide completely accurate and correct information about the vehicle type and its technical condition at the time of registration.</li>
</ul>

<h2>2. Plan Subscriptions &amp; Price Changes</h2>
<ul>
<li>Annual subscriptions are available through two plans (the Commercial Plan and the Original Plan).</li>
<li>Prices shown on the platforms are approximate base prices starting from the announced minimum, and the final value varies precisely according to the vehicle's manufacturing origin, type, model, and year (as spare parts costs differ between Chinese, American, and German vehicles).</li>
<li>The customer is responsible for paying any price differences based on the approved technical inspection report for their vehicle type.</li>
</ul>

<h2>3. Smart Activation Journey Policy</h2>
<ul>
<li>Immediate Activation: Service begins immediately after an initial comprehensive inspection of the vehicle is carried out by our engineers to verify its safety.</li>
<li>Delayed Activation: Allows the customer to postpone activation of benefits for a waiting period of up to (60 days). During the waiting period, the customer is not entitled to claim any free maintenance work or spare parts until this period has elapsed and the package is officially in effect.</li>
</ul>

<h2>4. Warranty &amp; Spare Parts</h2>
<ul>
<li>The center guarantees that all spare parts used in the "Original Plan" are 100% genuine parts imported from the authorized agent.</li>
<li>The center guarantees that the parts used in the "Commercial Plan" are certified spare parts, conforming to specifications and standards, and come with a specific warranty against manufacturing defects and workmanship.</li>
<li>The warranty does not cover faults resulting from human misuse, traffic accidents, natural disasters, or any external maintenance carried out outside our certified center during the subscription period.</li>
</ul>

<h2>5. Subscription Cancellation &amp; Refunds</h2>
<ul>
<li>The customer has the right to cancel the subscription and obtain a refund within the specified statutory period (e.g., 14 days from the subscription date), provided no maintenance, inspection, or towing service has been used. Applicable administrative and bank fees will be deducted.</li>
</ul>

<h2>6. Governing Law</h2>
<ul>
<li>These terms and conditions are governed by and interpreted in accordance with the regulations and laws applicable in the Kingdom of Saudi Arabia, and the courts of Riyadh shall have jurisdiction over any dispute arising therefrom.</li>
</ul>
HTML;

        $privacyAr = <<<'HTML'
<p>تحرص "ساعدني" على حماية خصوصية مستخدميها، وتوضح هذه السياسة كيفية جمع بياناتك الشخصية واستخدامها وحمايتها عند استخدامك لتطبيقنا وخدماتنا.</p>

<h2>1. البيانات التي نجمعها</h2>
<ul>
<li>بيانات الحساب: الاسم، رقم الهاتف، البريد الإلكتروني.</li>
<li>بيانات المركبة: نوع السيارة، الموديل، سنة الصنع، ولوحة التسجيل.</li>
<li>بيانات الموقع: لتحديد أقرب مركز صيانة وتقديم خدمات السحب.</li>
<li>بيانات الدفع: تتم معالجتها عبر بوابات دفع آمنة معتمدة، ولا يتم تخزين بيانات البطاقات لدينا.</li>
</ul>

<h2>2. كيفية استخدام البيانات</h2>
<ul>
<li>تقديم خدمات الصيانة والفحص والسحب والاشتراكات.</li>
<li>التواصل معك بخصوص حجوزاتك واشتراكاتك وحالة سيارتك.</li>
<li>تحسين جودة الخدمات وتطوير التطبيق.</li>
</ul>

<h2>3. مشاركة البيانات</h2>
<ul>
<li>لا تتم مشاركة بياناتك مع أطراف خارجية إلا بقدر ما يلزم لتقديم الخدمة (مثل بوابات الدفع وشركات السحب) أو عند الالتزام بمتطلبات قانونية.</li>
</ul>

<h2>4. أمان البيانات</h2>
<ul>
<li>نطبق إجراءات تقنية وتنظيمية مناسبة لحماية بياناتك من الوصول غير المصرح به أو الفقدان أو سوء الاستخدام.</li>
</ul>

<h2>5. حقوق المستخدم</h2>
<ul>
<li>يحق لك الاطلاع على بياناتك وتحديثها أو طلب حذف حسابك في أي وقت من خلال التطبيق أو بالتواصل مع خدمة العملاء.</li>
</ul>

<h2>6. التعديلات على السياسة</h2>
<ul>
<li>قد يتم تحديث سياسة الخصوصية من وقت لآخر، وسيتم إشعار المستخدمين بأي تغييرات جوهرية عبر التطبيق.</li>
</ul>
HTML;

        $privacyEn = <<<'HTML'
<p>"Saedni" is committed to protecting the privacy of its users. This policy explains how we collect, use, and protect your personal data when you use our app and services.</p>

<h2>1. Data We Collect</h2>
<ul>
<li>Account data: name, phone number, email address.</li>
<li>Vehicle data: car type, model, year of manufacture, and license plate.</li>
<li>Location data: to determine the nearest maintenance center and provide towing services.</li>
<li>Payment data: processed through secure, certified payment gateways. We do not store card details ourselves.</li>
</ul>

<h2>2. How We Use Your Data</h2>
<ul>
<li>To provide maintenance, inspection, towing, and subscription services.</li>
<li>To communicate with you regarding your bookings, subscriptions, and vehicle status.</li>
<li>To improve service quality and develop the application.</li>
</ul>

<h2>3. Data Sharing</h2>
<ul>
<li>Your data is not shared with third parties except as necessary to provide the service (such as payment gateways and towing companies) or to comply with legal requirements.</li>
</ul>

<h2>4. Data Security</h2>
<ul>
<li>We implement appropriate technical and organizational measures to protect your data from unauthorized access, loss, or misuse.</li>
</ul>

<h2>5. User Rights</h2>
<ul>
<li>You have the right to view and update your data, or request deletion of your account at any time through the app or by contacting customer support.</li>
</ul>

<h2>6. Policy Updates</h2>
<ul>
<li>The privacy policy may be updated from time to time, and users will be notified of any material changes via the app.</li>
</ul>
HTML;

        Setting::updateOrCreate(['key' => 'legal_terms_ar'],   ['key' => 'legal_terms_ar',   'value' => $termsAr,   'type' => 'string']);
        Setting::updateOrCreate(['key' => 'legal_terms_en'],   ['key' => 'legal_terms_en',   'value' => $termsEn,   'type' => 'string']);
        Setting::updateOrCreate(['key' => 'legal_privacy_ar'], ['key' => 'legal_privacy_ar', 'value' => $privacyAr, 'type' => 'string']);
        Setting::updateOrCreate(['key' => 'legal_privacy_en'], ['key' => 'legal_privacy_en', 'value' => $privacyEn, 'type' => 'string']);
    }
}
