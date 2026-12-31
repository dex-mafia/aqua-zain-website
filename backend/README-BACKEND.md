# أكوا زين — الباك إند والداتابيز

## الوضع الحالي
- اللينك الحي على GitHub Pages ستاتيك فقط: GitHub Pages لا يشغّل PHP ولا MySQL، فالفورم هناك يفتح واتساب فقط.
- الباك إند جاهز في مجلد `backend/` ويشتغل عند الرفع على استضافة حقيقية (cPanel / Apache + PHP 8 + MySQL).

## الرفع على cPanel
1. أنشئ قاعدة بيانات MySQL ومستخدمًا لها من cPanel واربطه بها بكل الصلاحيات.
2. ارفع محتويات `docs/` إلى `public_html`، وارفع محتويات `backend/` إلى نفس `public_html`
   (فيصبح عندك `public_html/api/submit.php` و`public_html/admin.php`).
3. انسخ `api/config.example.php` إلى `api/config.php` على السيرفر فقط واملأ بيانات الداتابيز و`ip_salt` عشوائي طويل.
   لا ترفع `config.php` الحقيقي إلى GitHub أبدًا (موجود في `.gitignore`).
4. افتح `https://DOMAIN/install.php` مرة واحدة لإنشاء الجداول وحساب المدير (كلمة مرور 12+).
5. احذف `install.php` من السيرفر فورًا بعد التثبيت.
6. لوحة التحكم: `https://DOMAIN/admin.php` — فحص الصحة: `https://DOMAIN/api/health.php`

## الحماية المدمجة
- Prepared statements في كل الاستعلامات (ضد SQL Injection) و`EMULATE_PREPARES=false`.
- حد إرسال: 10 طلبات لكل IP كل 10 دقائق + Honeypot ضد البوتات + حد حجم 32KB + تحقق من الجوال/الإيميل.
- رفض POST من دومين آخر (Origin/Referer)، هيدرز أمان، أخطاء عامة بدون تسريب تفاصيل.
- لوحة تحكم: `password_hash/verify`، قفل بعد 5 محاولات دخول فاشلة / 15 دقيقة، CSRF، جلسة HttpOnly+SameSite،
  انتهاء بعد ساعة خمول، هروب HTML في العرض (ضد XSS)، وحماية CSV من Formula Injection.
- IPs لا تُحفظ صريحة، تُحفظ مهشّرة بـ SHA-256 مع Salt سري.

## ملحوظة ضغط/هجمات
الاختبار تم محليًا على نسخة الموقع (لا نضرب اللينك الحي). على الاستضافة الحقيقية فعّل Cloudflare أو
ModSecurity من cPanel أمام الموقع لصد DDoS، لأن PHP/MySQL وحدهما لا يصدان هجوم إغراق على مستوى الشبكة.
