# شرح الكود للمناقشة الفردية (قسم زكيا)

## 1) الفكرة العامة بجملتين
التطبيق API بلارافيل. المستخدم يسجل برقم الموبايل ويحصل على Token (Sanctum)، يطلب كتب مع موعد إرجاع لكل كتاب، والأدمن يغير حالة الطلب، وعند "تم الإرسال" ينخصم المخزون تلقائياً مرة واحدة فقط.

## 2) هيكلة الملفات (وين كل شي)
| الملف | شو بيعمل |
|---|---|
| `routes/api.php` | كل المسارات، مقسمة: عامة / مسجل دخول / أدمن |
| `app/Http/Controllers/AuthController.php` | register, login, logout |
| `app/Http/Controllers/ProfileController.php` | عرض وتعديل الملف الشخصي + رفع الصورة |
| `app/Http/Controllers/OrderController.php` | طلبيات المستعير |
| `app/Http/Controllers/Admin/OrderController.php` | طلبيات الأدمن |
| `app/Http/Requests/*` | التحقق من البيانات (Validation) لكل طلب |
| `app/Http/Resources/*` | شكل الـ JSON اللي يرجع للتطبيق |
| `app/Services/OrderService.php` | منطق إنشاء الطلبية |
| `app/Services/OrderStatusService.php` | تغيير الحالة + خصم المخزون |
| `app/Http/Middleware/AdminMiddleware.php` | يمنع غير الأدمن |
| `app/Http/Middleware/SetLocaleMiddleware.php` | اللغة من Accept-Language |
| `app/Enums/*` | القيم الثابتة (حالة الطلب، حالة الدفع، الدور) |
| `lang/ar`, `lang/en` | الترجمة (messages + validation) |

لماذا Controller رفيع و Service؟ حتى يبقى الكود واضح: الـ Controller يستقبل ويرد فقط، والمنطق المهم (الأسعار، المخزون) بمكان واحد.

## 3) التسجيل والدخول (4 علامات)
- **register**: `RegisterRequest` يتحقق من الاسم، رقم الموبايل (صيغة صحيحة + `unique`)، كلمة المرور (6 أحرف على الأقل). الـ `role` **لا يُقرأ من الطلب أبداً** (غير موجود في `$fillable`) فالقيمة الافتراضية `user`. كلمة المرور تتشفر تلقائياً بسبب `'password' => 'hashed'` في الـ Model. بعدها `createToken()` يرجع Token.
- **login**: نبحث عن المستخدم بالرقم و`Hash::check` للمقارنة. نفس المسار للأدمن والمستعير، والرد يحتوي `role`. عليه `throttle` ضد التخمين.
- **logout**: يحذف الـ Token الحالي فقط (`currentAccessToken()->delete()`).
- **profile**: GET يعرض، POST يعدل (POST لأنه فيه رفع صورة form-data). الصورة تتخزن في `storage/app/public/avatars` والصورة القديمة تنحذف. تحتاج `php artisan storage:link`.
- **AdminMiddleware**: إذا `role` مو `admin` يرجع 403. مسارات الأدمن كلها داخل `Route::middleware('admin')`.

## 4) الطلبيات (5 علامات)
**إنشاء الطلبية** (`OrderService::create`) داخل `DB::transaction`:
1. نجيب الكتب من قاعدة البيانات (السعر **من الداتابيز** مو من الطلب).
2. ننشئ الطلبية (preparing / unpaid).
3. لكل كتاب: نتحقق أن الكمية متوفرة، ونخزن `unit_price` (سعر الكتاب وقت الطلب) و`return_date` الخاص بالكتاب.
4. نحسب `total_price` ونحفظه.
5. **لا نخصم المخزون هنا**. إذا فشل أي شي، الـ transaction يتراجع عن كل شي.

**تغيير الحالة** (`OrderStatusService::changeStatus`):
- الحالات: `preparing → shipped → received`، خطوة وحدة للأمام فقط (`OrderStatus::next()`).
- نقفل صف الطلبية بـ `lockForUpdate()` حتى لا يغيرها طلبين بنفس اللحظة.
- عند `shipped` نستدعي `deductStock`: إذا `stock_deducted` مفعل نرجع بدون خصم (منع الخصم مرتين). غير هيك نقفل الكتب بـ `lockForUpdate()` (مرتبة بالـ id لتجنب deadlock)، نتأكد أن الكمية تكفي، ونعمل `decrement`، وبعدها `stock_deducted = true`.
- إذا ما كفى المخزون وقت الإرسال، يرجع خطأ 422 وما يتغير شي.

**المسارات**: المستعير يشوف طلباته فقط (البحث داخل `$user->orders()` فطلب شخص ثاني يرجع 404). الأدمن يشوف الكل مع فلترة `?status=`. تغيير حالة الدفع `unpaid / paid`. إضافة: المستعير يؤكد الاستلام `PATCH /orders/{id}/receive` (يغطي بند "المستعير يغير حالة الطلب" بالمشروع).

## 5) اللغتين (3 علامات)
`SetLocaleMiddleware` يقرأ أول حرفين من `Accept-Language`، إذا `ar` أو `en` يضبط اللغة، غير هيك الافتراضي `en`. الرسائل بـ `lang/*/messages.php` والتحقق بـ `lang/*/validation.php` (مع ترجمة أسماء الحقول). أخطاء 401 و404 كمان مترجمة (في `bootstrap/app.php`).

## 6) أسئلة متوقعة من الدكتور
- **ليش `unit_price` بجدول order_items؟** حتى لو تغير سعر الكتاب لاحقاً، الطلبية القديمة تبقى بسعرها.
- **ليش ما نخصم المخزون عند الطلب؟** لأن الطلب ممكن ينرفض أو ما يتجهز؛ الخصم الفعلي عند الإرسال حسب المطلوب.
- **شو يمنع الخصم مرتين؟** عمود `stock_deducted` + قفل الصف + منع الرجوع/التكرار بالحالات.
- **ليش `lockForUpdate`؟** لو أدمنين غيروا نفس الطلب بنفس اللحظة، الثاني ينتظر الأول ويشوف النتيجة الجديدة.
- **ليش Sanctum؟** Tokens بسيطة مناسبة لتطبيق موبايل.
- **ليش Enum؟** حتى ما نكتب نصوص ثابتة بكل مكان ونتجنب الأخطاء الإملائية.

## 7) ملاحظات الدمج مع رغد
- تم الدمج مع كود رغد: جدول الكتب والـ Model تبعها هي المستخدمة (بدون أي ملف مؤقت). كود الطلبيات يعتمد فقط على عمودي `quantity` و`price`.
- كل الردود (نجاح أو خطأ) بصيغة رغد الموحدة من `ApiResponseTrait`: `status` و`message` و`data` أو `errors`.
- عند إنشاء طلبية بيُنادى `NotificationService::notifyAdminNewOrder()` لإشعار صاحب المكتبة.
- ملفات الترجمة مشتركة: رغد تضيف مفاتيحها بنفس `lang/*/messages.php`.
