# 🎓 منصة علّمني (3lemne) - SaaS Educational Platform

منصة تعليمية متكاملة (SaaS) موجهة للمعلمين، المراكز التعليمية، الإداريين والطلاب لإدارة العملية التعليمية بالكامل: المواد، الجلسات والحصص، بنك الأسئلة، الاختبارات الإلكترونية والواجبات، التصحيح الآلي للمقالي بالذكاء الاصطناعي (AI Auto-Grading)، ومتابعة الحضور والمدفوعات والاشتراكات.

---

## 🔑 الحسابات وكلمات المرور الافتراضية (Default Credentials & Passwords)

> **هام جداً:** هذه البيانات تم إعدادها عبر الـ Seeders والـ Migrations لتتمكن من تسجيل الدخول فور استعادة المشروع:

| الدور (Role) | البريد الإلكتروني / الحساب | كلمة المرور (Password) | الملاحظات |
| :--- | :--- | :--- | :--- |
| **Admin (مدير النظام)** | `admin@example.com` | `password` | لوحة التحكم الكاملة عبر `/admin` |
| **Teacher (المعلم التجريبي)** | `teacher@example.com` | `password` | إدارة المواد والجلسات والطلاب والاختبارات |
| **Student (الطلاب)** | رقم هاتف الطالب أو `student_{id}@3lemne.local` | `123456` | كلمة المرور الافتراضية الموحدة لجميع حسابات الطلاب |
| **قاعدة البيانات (MySQL)** | اسم القاعدة: `3lemne` \| المستخدم: `root` | *فارغة (بدون كلمة مرور)* | الإعداد الافتراضي لـ XAMPP |

---

## ⚙️ ملف الإعدادات البيئية الكامل (`.env`)

عند تنزيل المشروع مجدداً، أنشئ ملف `.env` وانسخ فيه هذا المحتوى مباشرة:

```env
APP_NAME=3lemne
APP_ENV=local
APP_KEY=base64:9kEutW6XvLxdQP/EL3SiUHPajz354JeKRUMGQoTrx1c=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Africa/Cairo

APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=3lemne
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

# خدمة التصحيح الذكي للأسئلة المقالية (AI Auto-Grading via Groq Cloud / Qwen)
GROQ_API_KEY=your_groq_api_key_here
AI_BASE_URL=https://api.groq.com/openai/v1
AI_MODEL=qwen/qwen3.8-27b

# إعدادات بوابة الدفع (Paymob Integration)
PAYMOB_BASE_URL=https://accept.paymob.com
PAYMOB_SECRET_KEY=
PAYMOB_PUBLIC_KEY=
PAYMOB_INTEGRATION_ID=
PAYMOB_HMAC_SECRET=
PAYMOB_CURRENCY=EGP
```

---

## 🚀 خطوات تشغيل واستعادة المشروع (Restore & Run Instructions)

عند تحميل المشروع من GitHub على أي جهاز جديد:

```bash
# 1. استنساخ المستودع
git clone https://github.com/omaramer38/3lemne.git
cd 3lemne

# 2. تثبيت مكتبات PHP والـ Frontend
composer install
npm install

# 3. إعداد ملف البيئة ومفتاح التطبيق
cp .env.example .env
php artisan key:generate

# 4. ربط مساحة التخزين للملفات والوسائط
php artisan storage:link

# 5. تشغيل الـ Migrations والبيانات التجريبية
php artisan migrate --seed

# أو تشغيل Seeder إضافي للبيانات الاختبارية:
php artisan db:seed --class=SampleDataSeeder

# 6. بناء ملفات الواجهة
npm run build

# 7. تشغيل السيرفر المحلي
php artisan serve
```

---

## 🗄️ تفاصيل الـ Migrations وقاعدة البيانات (Database Architecture)

المشروع يحتوي على أكثر من 50 migration تغطي المنظومة بالكامل:

1. **الخطط والاشتراكات (Plans & Subscriptions):**
   - `create_plans_table`: خطط المعلمين (الحد الأقصى للطلاب، التخزين، الميزات).
   - `create_subscriptions_table`: اشتراكات المعلمين والدفعات.
   - `create_coupons_table`: كوبونات الخصم للاشتراكات.
   - `create_settings_table`: إعدادات النظام وبوابات الدفع (Paymob، فودافون كاش، إلخ).

2. **المستخدمين والصلاحيات (Users & Roles):**
   - `create_users_table`: جدول المستخدمين برتب: `admin`, `teacher`, `student`.
   - `add_student_id_to_users_and_seed_students`: ربط حسابات المستخدمين بالطلاب.
   - `set_default_student_passwords`: تعيين كلمة مرور افتراضية `123456` لجميع حسابات الطلاب.

3. **المواد والمجموعات (Subjects & Groups):**
   - `create_subjects_table`: المواد الدراسية التابعة لكل معلم.
   - `create_groups_table`: مجموعات الطلاب الدراسية.
   - `create_student_subjects_table`: ربط الطالب بالمادة والمجموعة.

4. **الجلسات والحصص (Sessions & Schedule):**
   - `create_user_sessions_table` & `create_student_sessions_table`: تنظيم الحصص، الروابط (Zoom)، الموقع، المواعيد المتكررة (Recurring schedule).

5. **المذكرات والفيديوهات (Materials & Playlists):**
   - `create_materiales_table`: ملفات PDF والفيديوهات والملحقات.
   - `create_playlists_table`: قوائم التشغيل التعليمية مع دعم الفيديوهات المدفوعة.
   - `create_video_views_table` & `create_playlist_payments_table`: تتبع مشاهدات الفيديوهات ودفعات القوائم.

6. **بنك الأسئلة والاختبارات (Question Bank & Quizzes):**
   - `create_question_bank_tables` & `create_units_table`: بنك الأسئلة المبوب حسب الوحدات والدروس.
   - `create_quizzes_table`: إدارة الامتحانات والكويزات وروابطها العامة.
   - `create_quiz_questions_table` & `create_quiz_options_table`: أسئلة الاختيار من متعدد والمقالي مع دعم الصور والدرجات.
   - `create_quiz_attempts_table` & `create_quiz_responses_table`: محاولات الطلاب، الوقت، الدرجات والتصحيح.
   - `add_essay_support_to_quizzes_and_responses`: دعم الأسئلة المقالية والتصحيح بالذكاء الاصطناعي (AI grading).

7. **الواجبات والتسليمات (Assignments & Submissions):**
   - `create_assignments_and_submissions_tables`: نشر الواجبات، رفع إجابات الطلاب (PDF / صور)، واشتراط سداد المصاريف الشهرية للتسليم.

8. **المالية والمدفوعات (Payments):**
   - `create_student_payments_table`: تسجيل مدفوعات الطلاب (شهرية، حصص، مذكرات) مع الملاحظات ونوع الدفع.

9. **الإشعارات والدروس التعليمية (Announcements & Tutorials):**
   - `create_announcements_table`: تنبيهات المعلمين والطلاب.
   - `create_system_tutorials_table`: فيديوهات وإرشادات الاستخدام الموجهة.
   - `create_system_incident_reports_table`: تقارير المشاكل والأعطال.

---

## 🛠️ التقنيات المستخدمة (Tech Stack)

- **Backend Framework:** Laravel 12 (PHP 8.2+)
- **Frontend:** Tailwind CSS, Alpine.js, Blade
- **AI Engine:** Groq Cloud (Qwen 3.8 / Qwen 2.5 72B) للتقييم والتصحيح التلقائي
- **Authentication & Security:** Laravel Breeze, Custom Role Middleware, Policies
- **Database:** MySQL
