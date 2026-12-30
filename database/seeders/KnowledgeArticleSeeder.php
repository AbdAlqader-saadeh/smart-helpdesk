<?php

namespace Database\Seeders;

use App\Models\KnowledgeArticle;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class KnowledgeArticleSeeder extends Seeder
{
    /**
     * Seed bilingual (English & Arabic) knowledge-base articles without making external API calls.
     */
    public function run(): void
    {
        $articles = [
            [
                'slug' => 'password-reset-account-recovery',
                'locale' => 'en',
                'title' => 'Password Reset & Account Recovery',
                'body' => "To reset your password, open the Sign in page and follow the password recovery instructions sent to your registered email address.\n\nReset links expire after 60 minutes for security. If the email does not arrive within five minutes, check your spam or junk folder and verify you entered the exact email address used during registration.\n\nAfter resetting your password, all previously issued API tokens should be rotated or revoked from your account settings or by signing out.",
            ],
            [
                'slug' => 'billing-invoices-failed-payments',
                'locale' => 'en',
                'title' => 'Billing, Invoices & Failed Payments',
                'body' => "Invoices are generated monthly and delivered to the primary billing email address on your workspace.\n\nIf a card payment fails with a timeout or gateway error (such as HTTP 502), wait a few minutes and retry the payment before opening a duplicate order. Bank authorization holds usually clear automatically within 3 to 5 business days.\n\nTo request an invoice copy or update your billing address, include your workspace email and invoice number when opening a support ticket.",
            ],
            [
                'slug' => 'two-factor-authentication-setup',
                'locale' => 'en',
                'title' => 'Two-Factor Authentication (2FA) Setup',
                'body' => "Two-factor authentication adds a second verification step when signing in to sensitive accounts.\n\nScan the QR code with an authenticator app such as Google Authenticator, Authy, or 1Password, then enter the 6-digit code to confirm setup.\n\nStore your recovery codes in a secure password manager. If you lose access to your authenticator device, contact support with a verified ticket from your registered email address.",
            ],
            [
                'slug' => 'support-hours-response-sla',
                'locale' => 'en',
                'title' => 'Support Hours & Response SLA',
                'body' => "Our support team operates Sunday through Thursday from 09:00 to 18:00 UTC.\n\nTarget first-response times depend on ticket priority: Urgent tickets within 1 hour, High priority within 4 hours, Medium priority within 1 business day, and Low priority within 2 business days.\n\nUrgent and High-priority tickets automatically alert our on-call support agents via email and Telegram.",
            ],
            [
                'slug' => 'ar-password-reset-account-recovery',
                'locale' => 'ar',
                'title' => 'إعادة تعيين كلمة المرور واستعادة الحساب',
                'body' => "لإعادة تعيين كلمة المرور، افتح صفحة تسجيل الدخول واتبع رابط الاستعادة الذي يصلك على بريدك الإلكتروني المسجل.\n\nتنتهي صلاحية رابط إعادة التعيين بعد 60 دقيقة لأسباب أمنية. إذا لم تصلك الرسالة خلال خمس دقائق، تحقق من مجلد الرسائل غير المرغوب فيها وتأكد من كتابة البريد الإلكتروني المستخدم عند التسجيل.\n\nبعد تغيير كلمة المرور، يُنصح بتسجيل الخروج من الجلسات القديمة لإبطال رموز الوصول السابقة.",
            ],
            [
                'slug' => 'ar-billing-invoices-failed-payments',
                'locale' => 'ar',
                'title' => 'الفواتير وأخطاء الدفع',
                'body' => "تصدر الفواتير شهرياً وتُرسل إلى البريد الإلكتروني الأساسي الخاص بالفوترة في مساحة عملك.\n\nإذا فشل الدفع بسبب انتهاء المهلة أو خطأ مؤقت من بوابة الدفع مثل 502، انتظر بضع دقائق وأعد المحاولة دون إنشاء طلب مكرر. المبالغ المحجوزة مؤقتاً لدى البنك تُرفع عادةً خلال 3 إلى 5 أيام عمل.\n\nلطلب نسخة من الفاتورة أو تحديث بيانات الفوترة، افتح تذكرة دعم وأرفق رقم الفاتورة وبريد الحساب.",
            ],
            [
                'slug' => 'ar-two-factor-authentication-setup',
                'locale' => 'ar',
                'title' => 'إعداد التحقق بخطوتين لحماية الحساب',
                'body' => "يضيف التحقق بخطوتين طبقة حماية إضافية عند تسجيل الدخول إلى الحسابات الحساسة.\n\nامسح رمز QR باستخدام تطبيق مصادقة مثل Google Authenticator أو Authy، ثم أدخل الرمز المكوّن من 6 أرقام لتأكيد التفعيل.\n\nاحتفظ برموز الاسترداد في مدير كلمات مرور آمن. إذا فقدت الوصول إلى جهازك، افتح تذكرة دعم من بريدك الإلكتروني المسجل للتحقق والمساعدة.",
            ],
            [
                'slug' => 'ar-support-hours-response-sla',
                'locale' => 'ar',
                'title' => 'ساعات عمل الدعم وزمن الاستجابة',
                'body' => "يعمل فريق الدعم الفني من الأحد إلى الخميس بين الساعة 09:00 و18:00 بتوقيت UTC.\n\nأهداف زمن الاستجابة الأولي حسب الأولوية: العاجلة خلال ساعة واحدة، العالية خلال 4 ساعات، المتوسطة خلال يوم عمل واحد، والمنخفضة خلال يومَي عمل.\n\nتُرسل التذاكر العالية والعاجلة تنبيهات تلقائية لفريق الدعم عبر البريد الإلكتروني وتيليجرام.",
            ],
        ];

        foreach ($articles as $data) {
            $article = KnowledgeArticle::query()->firstOrNew(['slug' => $data['slug']]);
            $article->fill([
                'title' => $data['title'],
                'body' => $data['body'],
                'locale' => $data['locale'],
                'is_published' => true,
            ]);
            $article->forceFill([
                'slug' => $data['slug'],
                'organization_id' => $article->organization_id ?? Organization::default()->id,
            ])->save();
        }
    }
}
