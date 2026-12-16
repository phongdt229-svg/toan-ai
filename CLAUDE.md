# TOÁN AI — Hướng dẫn làm việc trong repo

Nền tảng học Toán lớp 1–12 (Laravel 12 + Blade + Bootstrap 5 + MariaDB).

## Đọc trước khi code

1. [TOAN_AI_SPEC.md](TOAN_AI_SPEC.md) — yêu cầu sản phẩm (nguồn sự thật về **làm gì**)
2. [PROJECT_PLAN.md](PROJECT_PLAN.md) — kiến trúc, schema, API, RBAC matrix, roadmap (**làm thế nào**)

Roadmap **Phase 0–10 đã xong**. Triển khai production: [docs/DEPLOY.md](docs/DEPLOY.md).

## Nguyên tắc không được phá

- Controller mỏng; business logic ở `app/Services/`.
- Mọi action ghi dữ liệu: **Form Request** + **Policy/Gate**. Không ngoại lệ.
- Không hard-code giá, quota, quyền — lấy từ DB (`packages`, `package_features`, `permissions`).
- Frontend không quyết định số tiền và không quyết định quyền truy cập nội dung.
- AI không tự publish nội dung — output vào bảng draft, người duyệt mới vào bảng thật.
- Mobile-first: viết CSS cho mobile trước, `@include media-breakpoint-up(lg)` để mở rộng.
- `Model::shouldBeStrict()` đang bật ở local → lazy loading sẽ **nổ exception**. Luôn eager load.
- Nội dung HTML do người dùng soạn phải qua `HtmlSanitizer` **lúc lưu**, không lọc lúc hiển thị.
- Đáp án đúng chỉ đọc từ DB; bộ câu hỏi phát cho học sinh phải giữ phía server (session/DB), không tin id client gửi.
- Thời gian làm bài do server quyết (`expires_at`). Client chỉ hiển thị.
- Relation có `orderByPivot` đừng gọi `count()`/`max()` trực tiếp — MariaDB strict mode từ chối; query thẳng bảng pivot.
- Cột thời gian NOT NULL thứ hai trong một bảng dùng `dateTime`, không dùng `timestamp` (MariaDB 10.4).
- Module khác cần phản ứng khi học sinh làm đề/học xong bài → nghe event `ExamAttemptFinished` / `LessonCompleted`, đừng gọi thẳng từ `ExamService`/`ProgressService`.
- Relation có `withTrashed` (vd `AssignmentStudent::assignment`) — khi thống kê nhớ thêm `whereNull('deleted_at')`.
- Mailable: không đặt thuộc tính `$from`, `$to`, `$subject` — trùng thuộc tính có sẵn của Laravel.
- Không viết `?>` trong comment `//` của file PHP — PHP coi đó là thẻ đóng.
- AI: mọi lời gọi đi qua `AiProviderInterface`; test dùng `FakeProvider` (`push()`, `failNext()`, `lastRequest()`), không gọi API thật.
- AI không bao giờ quyết định đúng/sai hay tự xuất bản nội dung. Output AI hiển thị qua `AiText::toHtml` (escape).
- `.env`: `AI_PROVIDER=fake` khi dev; chạy thật cần `AI_PROVIDER=openai` + `OPENAI_API_KEY`.
- Lộ trình học (`LearningPathService`) tự cập nhật qua listener `SyncLearningPath` — đừng đánh dấu mục lộ trình bằng tay trong controller.
- Gói học: hỏi `SubscriptionService::limit()/allows()` hoặc `AccessControlService`, đừng tự query `subscriptions`.
  Thêm khoá tính năng mới → thêm vào `PackageFeature::KEYS` + `KEY_TYPES` **và** chỗ kiểm tra trong code.
- Thanh toán: chỉ `PaymentService` đổi trạng thái đơn. Không bao giờ kích hoạt gói từ return URL / query string / dữ liệu client.
  Local dùng `PAYMENT_GATEWAY=fake` → nút "Xác nhận thanh toán" ở trang giả lập; chạy MoMo sandbox cần key + URL IPN public (ngrok).
- Mã giảm giá: số tiền giảm chỉ tính ở `VoucherService`, client chỉ gửi chuỗi mã (session giữ MÃ, không giữ SỐ TIỀN).
  Lượt dùng đếm từ bảng `voucher_redemptions` (giữ chỗ lúc tạo đơn → `redeemed_at` khi trả xong → `released_at` khi đơn hỏng),
  không dùng cột đếm sẵn. Mã giảm 100% không đi qua cổng — `PaymentService::settleFreeOrder()`.
- Header bảo mật do `SecurityHeaders` gửi; CSP chưa chặn script inline — đừng thêm nguồn script ngoài (CDN) mà không cập nhật CSP.
- Sửa `public/sw.js` → tăng `VERSION` để trình duyệt bỏ cache cũ. Không cho service worker cache API, làm bài, thanh toán.
- Số liệu dashboard admin cache 10 phút (`AnalyticsService`) — test/thao tác cần số mới thì gọi `forget()`.
- Kích hoạt gói chỉ qua `SubscriptionService::activate()` (idempotent, cộng nối) — không `update(['status' => 'active'])` tay.
- Form công khai (hỗ trợ, báo lỗi nội dung) phải có `MathCaptcha` + honeypot + throttle — xem `SupportTicketRequest`.
- Nội dung Trung tâm hướng dẫn nằm ở [config/guides.php](config/guides.php) (không có bảng DB). Thêm bài = thêm một phần tử;
  `links` chỉ ghi **tên route** (`'packages.index'`, hoặc `'guides.show:slug'` để trỏ bài khác) vì config nạp trước route.
  `GuideTest` mở tất cả các bài nên gõ sai tên route sẽ bị test bắt ngay.
- Hướng dẫn người mới: nội dung ở [config/onboarding.php](config/onboarding.php) (danh sách "Bắt đầu" theo vai trò + tour theo
  tên route). Mục danh sách tự tích từ dữ liệu thật — thêm mục = thêm điều kiện ở `OnboardingService::conditions()`.
  Tour bám thuộc tính **`data-tour="..."`** (menu: khoá `'tour'` trong `config/navigation.php`), không bám class CSS:
  đổi giao diện mà xoá mất `data-tour` thì `OnboardingTest` đỏ. Tour chỉ MỜI lần đầu, không tự làm mờ màn hình.
- Quên mật khẩu: mọi logic ở `PasswordResetService`; giữ nguyên tắc "thông báo giống nhau dù email có tồn tại hay không".
  Local `MAIL_MAILER=log` → link đặt lại nằm trong `storage/logs/laravel.log`.
- Câu hỏi trong kiểm tra đầu vào là **bản chụp**; chấm qua `PlacementTestQuestion::toQuestion()` để dùng lại `GradingService`.
- Xác thực email: **đăng ký không còn bước xác nhận email** (yêu cầu 31/10) — không gắn `SendEmailVerificationNotification`
  vào `Registered`, không banner nhắc, không middleware `verified` ở `packages.*`. `User` vẫn `MustVerifyEmail` và route
  `verification.*` còn đó chỉ để `EmailChangeService` (quản trị đổi hộ email → gửi lại link). Đừng thêm `verified` vào route mới.
- Thông báo lỗi nhập liệu: tiếng Việt ở `lang/vi/validation.php` (có cả quy tắc `password.*`). Thêm quy tắc mới trong
  Form Request mà thông báo tiếng Anh lọt ra → bổ sung khoá tương ứng vào file đó. Ngày sinh học sinh phải khớp lớp
  (`App\Rules\BirthDateMatchesGrade`: tuổi chuẩn = lớp + 5, cho sớm 2 / muộn 3 năm).
- Cổng theo vai trò bật/tắt được: **phụ huynh đang tạm ẩn** (`PARENT_PORTAL_ENABLED`, mặc định `false`), giáo viên mở
  (`TEACHER_PORTAL_ENABLED`, mặc định `true`); `phpunit.xml` bật cả hai cho test của từng cổng. Mọi kiểm tra đi qua `App\Support\RolePortal`:
  chặn ở `LoginRequest`, middleware `active` (đẩy phiên đang đăng nhập ra), `portal:parent` (route 404), `ImpersonationService`,
  `DropClosedPortalNotifications` + `SendWeeklyParentReport` (không gửi thông báo theo dõi). Menu, checklist, bài hướng dẫn có khoá `'portal' => 'parent'`.
  Trang chủ dùng `$parentPortal`/`$signupUrl`: khi đóng, đăng ký cho con đi qua tài khoản học sinh và bỏ các câu hứa bố mẹ theo dõi được.
  Admin không bao giờ bị chặn. Thêm nội dung nhắc tới vai trò đó ở trang công khai thì bọc `RolePortal::enabled('parent')`.
  Không xoá dữ liệu: bật lại là mọi thứ còn nguyên. Test: `RolePortalTest`.
  Blade không nhận directive viết liền sau chữ (`dõi@endif`) — sẽ lỗi 500, dùng `{{ cond ? '…' : '' }}` hoặc để trước/sau là thẻ HTML.
- Menu học sinh: "Hỏi đáp" gom hỏi đáp theo chủ đề + hỏi AI (tab `partials/ask-tabs`); "Lớp của tôi" đã gỡ khỏi menu
  (route `student.classes.*` vẫn chạy để nhập mã lớp từ trang Bài được giao).
  Hình học phẳng / không gian **không ở menu** — hiện thành thẻ trên trang Học của lớp phù hợp
  (`config/learning.php → geometry_tools.levels`: phẳng 6–10, không gian 8, 9, 11, 12). Test: `GeometryToolsPlacementTest`.
- Xoá tài khoản: chỉ qua `AccountDeletionService` (soft delete → 30 ngày → `anonymise()`), không `User::delete()` tay.
  Thêm bảng mới chứa dữ liệu cá nhân thì **phải bổ sung vào `anonymise()`**, nếu không là vi phạm Chính sách bảo mật.
  Lệnh dọn: `accounts:purge` (đã đặt lịch 03:00 hằng ngày).
- Trang lỗi + trang bảo trì (`resources/views/errors/`) không được dùng `@vite`, `csrf_token()`, DB hay `route()` —
  chúng phải hiện được đúng lúc hệ thống hỏng hoặc đang deploy. `ErrorPagesTest` canh điều này.
- Bảo trì bật/tắt ở Quản trị → Bảo trì (`MaintenanceModeService`, vẫn gọi `artisan down/up` chứ không tự ghi file:
  lệnh này còn tạo `storage/framework/maintenance.php` mà `public/index.php` nạp trước cả Composer).
  `bootstrap/app.php` cố ý **không chặn** `up`, `dang-nhap`, `quan-tri/bao-tri` — đường cứu hộ khi admin mất
  cookie bỏ qua. Thêm route vào danh sách này phải cân nhắc: mỗi mục là một cửa còn mở lúc site đang đóng.
  Cùng trang có nút **Làm mới cấu hình** (`ConfigRefreshService`): dọn + dựng lại config/route/view/event cache, reset OPcache —
  thay cho SSH `optimize:clear && optimize` sau khi sửa `.env`. Cố ý KHÔNG `cache:clear` (mất throttle, bản xem trước nhập đề…).
- Đo lường (GA4 + GTM + thẻ xác minh Search Console) khai ở `config/site.php`, nhúng ở `layouts/base`.
  Local/test để TRỐNG để không làm bẩn số liệu thật — thử thì đặt `GOOGLE_ANALYTICS_ID` / `GOOGLE_TAG_MANAGER_ID` trong `.env`.
  Bật thêm công cụ theo dõi nào cũng **phải khai vào Chính sách bảo mật §3 + §8** và sửa `legal_updated_at`;
  `SeoTest` có test canh đúng chuyện này. Trang chính sách là CMS ở Quản trị → Chính sách (`LegalPageService`,
  bảng `legal_pages`): admin tạo / sửa / ẩn / xoá trang; **slug cố định** từ lúc tạo (không nằm trong `$fillable`, form không có ô nhập,
  sinh từ tiêu đề, né trùng route có sẵn) — link đã đăng ký Bộ Công Thương không được gãy. Trang mới phục vụ qua `Route::fallback`
  (route cuối `routes/web.php`). Hai trang hệ thống Điều khoản/Bảo mật không xoá/ẩn được; nội dung NULL = bản mặc định
  `public/legal/_{terms,privacy}-default` (tự đổi theo cấu hình), đã soạn thì là văn bản cố định — bật dịch vụ mới thì nhắc admin sửa lại.
  Footer + "Các chính sách khác" + sitemap tự liệt kê trang đang bật. Production không chạy migrate được thì dùng
  `deploy/sql/2026-11-17-legal-pages.sql`. Test: `LegalPageTest`.
- Mã giảm giá công khai: `vouchers.is_public` **mặc định tắt** — mã của một chiến dịch riêng đem khoe ở
  trang Gói học là ai cũng dùng được. `VoucherService::publicOffers()` lọc luôn mã hết lượt/hết hạn.
  `quote()` nhận user **nullable**: phần lớn người bấm link `?ma=` là khách chưa đăng nhập.
- Nút cài ứng dụng (`resources/js/install-app.js`) gửi xuống ở trạng thái `hidden`, chỉ hiện khi trình duyệt
  bắn `beforeinstallprompt`. Safari iPhone không bắn — bài hướng dẫn "Cài như ứng dụng" lo phần đó.
- Hỏi đáp: mọi luật an toàn ở `QaService` — lọc HTML lúc lưu, tự ẩn khi đủ `REPORTS_TO_HIDE` lượt báo,
  không sửa được câu hỏi đã có người trả lời. `answers_count` là cột đếm sẵn: ẩn/hiện câu trả lời phải gọi lại `syncAnswerCount()`.
  Một người chỉ báo xấu một lần cho mỗi nội dung (unique ở DB) — nếu không nó thành công cụ bắt nạt.
- Khung chương trình 1–12 ở [database/data/curriculum.php](database/data/curriculum.php), nạp bằng
  `php artisan db:seed --class=CurriculumSkeletonSeeder` (idempotent, **không ghi đè** chương/chủ đề thêm tay).
  Đây là BỘ KHUNG — tên chương mỗi bộ sách một khác, giáo viên sửa ở Quản trị → Chương trình.
- Trang chủ **chỉ được quảng cáo thứ sản phẩm có thật**. Chưa có điểm thưởng nên hero không được
  nói tới — `FooterSocialLinksTest` canh chuyện này. Chuỗi ngày học (streak) đã có từ 09/10: một ngày tính khi
  học thực ≥ `learning.streak_min_minutes` phút (`STREAK_MIN_MINUTES`, mặc định 10 — D-04).
- Đổi email: **không đổi thẳng** — địa chỉ mới nằm ở `users.pending_email` cho tới khi người dùng bấm link
  gửi TỚI ĐỊA CHỈ MỚI (`EmailChangeService`). Địa chỉ cũ luôn được báo ngay kèm link huỷ.
  Thư xác nhận phải gửi qua `Notification::route('mail', $newEmail)` — `$user->notify()` sẽ đi về địa chỉ cũ.
  Quản trị đổi hộ được (`admin.users.email`) nhưng đặt lại `email_verified_at = null`.
- **Không dùng `confirm()`/`alert()` của trình duyệt.** Xác nhận thao tác: thêm `data-confirm="Câu hỏi?"`
  vào `<form>` hoặc `<a>` (kèm `data-confirm-ok="Xoá"` cho rõ hành động); cần chờ kết quả trong JS thì
  `await window.confirmDialog('...')`. Nút màu đỏ thì hộp thoại tự đỏ theo. `ConfirmDialogTest` quét
  toàn bộ view để chặn hộp thoại mặc định quay lại.
- Push (Web Push + VAPID): khoá ở `config/push.php`, chưa khai thì tính năng **tắt hẳn** (không hiện công tắc).
  Notification muốn đẩy thì khai `toPush()` + thêm `WebPushChannel::class` vào `via()`.
  Sửa `public/sw.js` nhớ tăng `VERSION`. Sinh khoá: `php artisan push:keys`
  (Windows cần `OPENSSL_CONF=C:/xampp/apache/conf/openssl.cnf`).
- Dải cookie có HAI bản: có GA/GTM thì **hỏi đồng ý** (2 nút), không có thì chỉ **thông báo** (nút Đã hiểu).
  Hai lựa chọn lưu ở hai cookie khác nhau: bấm Đã hiểu **không phải** là đồng ý cho đo lường,
  sau này bật GA vẫn phải hỏi lại.
- Đo lường chỉ nạp khi người dùng đã bấm Đồng ý cookie — chặn ở **server** (`$analyticsAllowed` trong `layouts/base`),
  không nạp rồi mới tắt. Lựa chọn lưu qua POST `cookie.store` nên chạy cả khi tắt JS.
  Thêm công cụ theo dõi mới thì phải đặt sau cùng cổng này.
- GEO (công cụ AI): `/llms.txt` sinh từ dữ liệu thật ở `LlmsTxtService` — đừng viết tay giá/tính năng vào đó.
  FAQ trang chủ ở `App\Support\LandingFaq` (dùng chung cho khối FAQ, JSON-LD FAQPage và llms.txt).
  Bài hướng dẫn khai `HowTo` (bước ↔ anchor `#buoc-N`). IndexNow chỉ qua `IndexNowService::queue()`
  (BlogService đã gọi khi đăng/sửa/xoá bài), tắt hẳn khi `INDEXNOW_KEY` trống. Bot AI được phép trong robots.txt — cố ý.
- Thương hiệu chính là **"Math AI"** — viết đúng tên này (hoặc `config('site.brand')`). "TOÁN AI" chỉ là tên phụ
  trong `SITE_ALTERNATE_NAMES`; `GeoTest` báo đỏ nếu tên cũ lọt lại vào `resources/views`.
- Chương trình công khai `/chuong-trinh/*` (`PublicCurriculumService`) chỉ lộ cấu trúc + tên phần, **không bao giờ
  chọn `lesson_sections.content`** — nội dung bài phải đăng nhập (spec §6). `PublicCurriculumTest` canh chuyện này.
- SEO từ khoá ([docs/SEO_KEYWORDS.md](docs/SEO_KEYWORDS.md)): trang chủ nhắm "học toán online", `/hoc-toan-voi-ai`
  nhắm "học toán với AI" — `SeoKeywordsTest` canh title/H1. FAQ trang AI ở `App\Support\AiTutorFaq`, phải khớp hành vi
  thật của AI Tutor (`PromptBuilder`, `TutorAccessGuard`), không ghi số lượt/giá. Trang giới thiệu có dòng
  "Biên soạn · Cập nhật" (`page-byline`, `PageAuthor`): **sửa nội dung thì sửa ngày** ghi trong view, không dùng mtime.
  Nguồn trích dẫn chỉ đặt link đã mở được thật.
- Thêm trang công khai mới → thêm vào `SitemapController`; trang sau đăng nhập thì thôi (đã `noindex` ở `layouts/app`).
  Kèm `@include('public.partials.breadcrumb', ['items' => [['Tên', route(...)]]])` (tự thêm "Trang chủ", hiện + khai
  BreadcrumbList cùng lúc); trang đã khai BreadcrumbList trong `@graph` riêng thì truyền `'schema' => false`.
  Thêm trang vào `BreadcrumbTest::pages()` — test bắt khai hai lần hoặc tên lệch với thanh hiển thị.
  Thẻ OG/Twitter đặt sẵn ở `layouts/base`, trang nào cần preview riêng thì khai `@section('og_title'/'og_description'/'og_image')`.
- Xác thực 2 bước: chỉ qua `TwoFactorService` (TOTP tự cài). Mật khẩu đúng + có 2FA → đăng xuất ngay, chỉ nhớ id trong
  session tới khi nhập mã (`TwoFactorChallengeController`). Đừng `Auth::login()` tay ở chỗ khác. `ADMIN_REQUIRE_2FA=true` bắt buộc admin.
- Đăng nhập hộ: chỉ qua `ImpersonationService`. Route mới mà người mượn tài khoản KHÔNG được làm (đổi mật khẩu/email,
  xoá tài khoản, tiêu tiền) → thêm tên route vào `BlockWhenImpersonating::BLOCKED`.
- Bản sao dữ liệu cá nhân (`DataExportService`) và ẩn danh (`anonymise()`) là hai mặt của một việc: thêm bảng mới chứa
  dữ liệu cá nhân thì sửa CẢ HAI.
- Ảnh đại diện: chỉ qua `AvatarService` (vẽ lại JPEG 256px, bỏ EXIF). Cần `php artisan storage:link`. Đừng lưu file người dùng gửi lên nguyên bản.
- Sentry tắt khi `SENTRY_LARAVEL_DSN` trống; giữ `send_default_pii=false` (dữ liệu trẻ em). Bật thêm dịch vụ bên thứ ba nào
  cũng phải khai vào Chính sách bảo mật §3 và sửa `legal_updated_at`.
- Chuyển khoản QR (`bank_qr`, `BankQrGateway`): QR VietQR dựng tại server (`App\Support\VietQr`, không gọi img.vietqr.io),
  nội dung CK = mã đơn. Xác nhận qua webhook SePay `api/v1/payment/bank-qr/webhook` (header `Authorization: Apikey`,
  KHÔNG ghi header vào log) hoặc quản trị bấm "Xác nhận đã nhận tiền" → `PaymentService::confirmBankTransfer()` (đi qua `apply()`).
  Không có cổng để hoàn: nút Hoàn tiền chỉ ghi sổ, quản trị tự chuyển trả. Thẻ `unmatched_bank` = tiền về mà không khớp đơn.
- Hoàn tiền: chỉ `PaymentService::refund()` (đơn → `refunded`, KHÔNG sửa status tay). Luôn ghi dòng `payment_refunds` `pending`
  TRƯỚC khi gọi MoMo và không tự gửi lại khi chưa rõ kết quả. Thêm chỗ nào kiểm "đã xử lý xong" cho đơn thì nhớ `isRefunded()`.
  Doanh thu luôn tính ròng `amount - refunded_amount` (hoàn một phần vẫn để đơn `paid`) — truy vấn doanh thu mới phải theo đúng công thức này.
- Số liệu GA trong Quản trị đọc qua `AnalyticsReportService` (service account chỉ đọc). File khoá JSON để ngoài repo, không commit.
- Blog/Tin tức: chỉ `App\Services\Content\BlogService` tạo/sửa/xoá (slug tự sinh, published_at chỉ đổi khi
  chuyển trạng thái, xoá ảnh bìa cũ khi thay/khi xoá bài). Chỉ admin viết — kiểm `isAdmin()` thẳng trong Form
  Request (không cần Policy riêng, `Gate::before` đã cho admin qua hết). Nội dung qua `HtmlSanitizer` như Lesson.
- Tạo đề bằng AI: chỉ câu giáo viên đã chấp nhận mới vào đề, đề luôn ở trạng thái Nháp (`createExamFromDraft`).
- Đổi model AI → thêm dòng giá ở `config/ai.php → pricing`, nếu không trang AI usage hiện 0₫ (có cảnh báo).
- Chart.js: canvas được bọc khung riêng bởi `sizeBox()` trong `resources/js/charts.js` — đừng đặt height lên `card-body`.
- JSON-LD trong Blade: viết `'@context'` làm key mảng PHP thì Blade nuốt mất — `@context` trùng tên directive
  mới của Laravel, bị thay bằng code PHP dù nằm trong chuỗi. Luôn viết `'@@context'` (và cho chắc `'@@graph'`)
  để Blade nhả ra đúng ký tự `@`. Xem `layouts/base.blade.php`, test canh bẫy này ở `SeoTest`.
- Nén HTML: `MINIFY_HTML=true` trong `.env` mới bật (`App\Http\Middleware\MinifyHtml`), mặc định TẮT —
  local để nguyên cho dễ đọc "View source". Test hành vi nén phải chạy trên **trang thật** (`$this->get('/')`),
  không chỉ HTML tự soạn — mẫu tự soạn dễ toàn đúng kiểu `>   <` nên không bắt được khoảng trắng lọt lưới
  cạnh nội dung được bảo vệ (`<script>`/`<pre>`/...), xem `MinifyHtmlTest`.
- Hiệu năng trang công khai (PageSpeed mobile ≥ 90): **Bootstrap Icons bản build chỉ giữ icon có trong code**
  (`scripts/bootstrap-icons.mjs`, `npm run build` tự chạy; `npm run dev` dùng bản đủ). Luôn viết ĐỦ tên class
  (`'bi-house'`), không ghép chuỗi (`'bi-' . $name`) — ghép thì icon mất ở production.
  KaTeX/driver.js nạp động (chỉ trang có `[data-math]` / khi mở tour) — đừng import tĩnh lại vào `app.js`.
  Công thức trang chủ viết sẵn bằng MathML. Font Be Vietnam Pro tự host (không dùng Google Fonts) ở entry riêng
  `resources/scss/webfonts.scss`, `layouts/base` chỉ gắn nó **sau first-contentful-paint** ở lượt xem đầu —
  đừng `@import` lại vào `app.scss` (font tranh băng thông với CSS chính, mobile 98 → 92). Font dự phòng cùng
  khổ (chống CLS khi đổi font) vẫn ở `_fonts.scss`.
  Trang chủ giống 100% mẫu V6 (`docs/hoctoan-layout-v6`): `layouts/base` + `@section('assets')` thay bundle Bootstrap/app.js bằng
  CSS inline của mẫu (`public/partials/landing-v6-*`, sao nguyên văn — đừng viết tay thêm, sửa mẫu thì chép lại). Vì vậy trang chủ
  KHÔNG có icon font, nút nổi Zalo/Facebook, footer chung (MOIT/mạng xã hội/liên hệ nằm ở footer các trang công khai khác),
  khối tin tức/PWA/chương trình cũ. FAQ ở `LandingFaq` (4 câu theo mẫu, dùng cho cả JSON-LD). Học phí cố ý "sắp công bố" (không in giá).
  Logo chính: `public/images/logo.png` (nền trong suốt, tách từ `public/icons/logo.jpg`; trên nền tối phải đặt trong ô trắng), dùng ở `components/brand`, trang lỗi và cả trang chủ V6 —
  chép lại mẫu V6 thì phải gắn lại logo ở `landing-v6-body` và giữ các rule thêm cuối `landing-v6-style` (`.site-logo`, sửa tràn ngang điện thoại);
  `LandingPageTest` canh logo, còn tràn ngang phải đo trên trình duyệt ở 320–430px.
- Gỡ lỗi 500 production: `public/_diag.php?token=DIAG_TOKEN` (đứng ngoài Laravel, xem `docs/DEPLOY.md §7.1`), `&debug=1`
  bật debug cho riêng trình duyệt đó qua `App\Support\DiagnosticDebug` (đọc ở đầu `AppServiceProvider::register`).
  Không bật `APP_DEBUG=true` cho cả site. `DIAG_TOKEN` trống = tắt hẳn (404); token < 32 ký tự cũng coi như tắt.
- Nhập đề Word (`DocxQuestionParser` + `App\Support\Docx\OmmlToLatex`): chỉ đọc công thức **Equation của Word (OMML)**;
  MathType dạng ảnh OLE không đọc được (cảnh báo bảo giáo viên Convert → Office Math). Kết quả tách giữ ở **cache server**
  theo (giáo viên, token), form xác nhận chỉ gửi token — không cho trình duyệt gửi lại đáp án. Lưu qua `QuestionImporter::importRows()`
  (chung đường với CSV). Text escape từng dòng rồi mới ghép `<br>`. Test dựng tệp bằng `App\Support\Docx\SimpleDocx`.
- Điểm thưởng (`App\Services\Rewards\RewardService`): chỉ để mở huy hiệu + xếp hạng tuần — **không đổi ra tiền/mã giảm giá** (chốt 19/11).
  Sổ cái `reward_points` unique (user, lý do, nguồn) → gọi lại vô hại; nguồn của đề là ĐỀ (không phải lượt làm). Số điểm ở
  `reward_rules` (Quản trị → Điểm thưởng). Huy hiệu khai ở `config/badges.php` — chỉ thêm, không đổi tên khoá đã trao.
  Cộng điểm qua listener `AwardLearningPoints` (`LessonCompleted`, `ExamAttemptFinished`, `StudySessionCompleted`) + heartbeat
  (ngày học đủ giờ). Không cộng khi đăng nhập hộ. Bảng xếp hạng tôn trọng `student_profiles.hide_from_leaderboard`.
- Giới thiệu bạn bè (`App\Services\Referral\ReferralService`): link `/gioi-thieu/{mã}` chỉ đặt cookie MÃ; gắn quan hệ lúc đăng ký
  học sinh. Phần thưởng là **mã giảm giá riêng** (`vouchers.owner_id` — `VoucherService` chặn người khác dùng, `publicOffers()` loại ra).
  Người giới thiệu chỉ được thưởng khi bạn mới trả **tiền thật** (event `PaymentCompleted`, bắn sau commit từ `PaymentService::apply()`);
  hoàn đủ tiền (`PaymentFullyRefunded`) → tắt mã thưởng chưa dùng. Mức thưởng ở `referral_settings` (Quản trị → Giới thiệu bạn bè).
  Module mới cần phản ứng khi đơn trả xong/hoàn tiền → nghe hai event này, đừng gọi thẳng từ `PaymentService`.
- Thi thử: đề `type=mock` + `mock_track` (grade10 | thpt), làm bài đi nguyên luồng `ExamService`; trang `/hoc-sinh/thi-thu`,
  danh sách Đề kiểm tra **loại** đề mock. Điểm thang 10 / hạng / chủ đề yếu ở `MockExamService`. Khoá theo `access_level` từng đề.
- Gói gia đình: `packages.max_members > 1`. Thành viên vào bằng `subscriptions.join_code` (sinh trong `SubscriptionService::activate()`),
  quyền đọc ở **một chỗ**: `SubscriptionService::effective()` xét cả `subscription_members`. Mọi thay đổi thành viên qua
  `FamilyPlanService` (khoá dòng, kiểm số chỗ, gắn/gỡ khỏi cả gói đang chạy lẫn gói gia hạn nối tiếp). Gia hạn tự chuyển thành viên.
- Bảng mới đợt 19/11 đã thêm vào `anonymise()` + `DataExportService`: `reward_points`, `user_badges`, `subscription_members`,
  `users.referral_code`. Production không migrate được thì chạy `deploy/sql/2026-11-19-growth-features.sql` (một lần).
- CI chạy `php artisan test` trên mỗi push/PR vào `main` ([.github/workflows/ci.yml](.github/workflows/ci.yml)).
  Job `pint --test` đã bật (repo đã dọn 24/09) — trước khi commit chạy `vendor/bin/pint`.

## Lệnh hay dùng

```bash
php artisan migrate:fresh --seed   # dựng lại DB + seed roles/permissions/grades/demo users
php artisan test                   # chạy trên DB toan_ai_test (MariaDB)
npm run dev                        # Vite dev server
npm run build                      # build assets
php artisan serve                  # http://localhost:8000
php artisan schedule:work          # chạy lịch định kỳ ở local (tự nộp bài hết giờ, hết hạn gói)
php artisan queue:work             # bắt buộc cho AI soạn bài của giáo viên, email báo cáo tuần, email thanh toán
```

MariaDB của XAMPP phải đang chạy. DB dev: `toan_ai`, DB test: `toan_ai_test`.

## Tài khoản demo (chỉ local, seed bởi `DemoUserSeeder`)

| Role | Email | Mật khẩu |
|---|---|---|
| Admin | `admin@gmail.com` | `password` |
| Giáo viên (đã duyệt) | `teacher@gmail.com` | `password` |
| Giáo viên (chờ duyệt) | `teacher-pending@gmail.com` | `password` |
| Học sinh | `student@gmail.com` | `password` |
| Phụ huynh | `parent@gmail.com` | `password` |

Ở `APP_ENV=local`, màn hình đăng nhập liệt kê các tài khoản này (bấm để điền, bấm đúp để đăng nhập) — danh sách lấy từ
`DemoUserSeeder::ACCOUNTS`, mật khẩu từ `config('app.demo_password')` (env `DEMO_PASSWORD`). Môi trường khác không hiện.

Lớp mẫu `6A1 — Toán`, mã tham gia **`TOAN6A`**, đã có học sinh demo và 3 bài giao (bộ câu hỏi, học bài, đề).

`SampleAnalyticsSeeder` (local) thêm 22 học sinh `hs01@gmail.com` … `hs22@gmail.com` (cùng mật khẩu demo),
8 chủ đề Lớp 6 kèm câu hỏi tự sinh, lịch sử luyện tập 30 ngày và kết quả bài giao — để dashboard quản trị
và báo cáo lớp của giáo viên có số liệu. Mastery **không** ghi thẳng mà tính lại qua `MasteryService`.

`SampleTeachersSeeder` (local) thêm 12 giáo viên `gv01@gmail.com` … `gv12@gmail.com` (cùng mật khẩu demo),
đã duyệt, có hồ sơ trường/môn đầy đủ — để danh sách giáo viên ở trang quản trị có số liệu thật.

## Quy ước

- Route web dùng tiếng Việt không dấu: `/dang-nhap`, `/hoc-sinh`, `/quan-tri`.
- Route name theo portal: `student.*`, `teacher.*`, `parent.*`, `admin.*`.
- API luôn dưới `/api/v1/` (prefix đặt ở `bootstrap/app.php`).
- Menu từng portal khai báo ở [config/navigation.php](config/navigation.php), `route => null` = chưa làm.
- Comment trong code viết tiếng Việt, giải thích **tại sao**, không mô tả lại code.

## Trước khi commit

- [ ] `php artisan test` xanh
- [ ] Không commit `.env`, không commit key MoMo/OpenAI
- [ ] Cập nhật checklist phase tương ứng trong `PROJECT_PLAN.md`
