<?php

/*
| Thông tin pháp lý / liên hệ hiện trên footer, trang Điều khoản và Chính sách bảo mật.
| ĐỂ TRỐNG hoặc giá trị mẫu ở local — trước khi chạy thật phải điền đúng thông tin đơn vị vận hành,
| vì đây là nội dung người dùng và cơ quan quản lý căn cứ vào.
*/

return [

    // Tên hiển thị trên logo. Đổi ở đây là đổi cả header, sidebar, footer.
    'brand' => env('SITE_BRAND', 'Math AI'),

    // Tên hiển thị trong NỘI DUNG trang chủ (mẫu V6). Logo/tiêu đề/JSON-LD vẫn theo `brand` — đổi thương hiệu toàn site
    // là việc riêng (hàng trăm chuỗi "Math AI" cứng trong view/test).
    'landing_name' => env('SITE_LANDING_NAME', 'Học Toán Online A.I'),

    'company' => env('SITE_COMPANY', 'TOÁN AI'),

    // Các tên khác người dùng / công cụ AI có thể gọi sản phẩm (khai `alternateName` trong JSON-LD và ở
    // /llms.txt) — để ChatGPT, Perplexity… nối "TOÁN AI", "Học Toán Online" và tên miền về CÙNG một
    // thực thể. Phân tách bằng dấu phẩy; tên trùng `brand` tự bỏ.
    'alternate_names' => array_values(array_filter(array_map('trim', explode(',', env('SITE_ALTERNATE_NAMES', 'TOÁN AI,Học Toán Online'))))),
    'email' => env('SITE_EMAIL', 'lienhe@hoctoanonline.com'),
    'hotline' => env('SITE_HOTLINE', ''),
    'address' => env('SITE_ADDRESS', ''),
    'office_address' => env('SITE_OFFICE_ADDRESS', ''),

    // Thông tin pháp nhân theo Giấy chứng nhận ĐKDN — website TMĐT phải công bố ở chân trang (NĐ 52/2013
    // Điều 29, hồ sơ Bộ Công Thương). Hiện ở footer qua SiteContact::companyDetails(); trống ô nào bỏ ô đó.
    'company_tax_code' => env('SITE_COMPANY_TAX_CODE', ''),
    'company_license_date' => env('SITE_COMPANY_LICENSE_DATE', ''),
    'company_license_place' => env('SITE_COMPANY_LICENSE_PLACE', ''),

    // Local SEO: tách tỉnh/thành, quận/huyện, mã bưu chính ra để JSON-LD khai PostalAddress đủ trường
    // (App\Support\SiteContact). Viết Y HỆT hồ sơ Google Doanh nghiệp — lệch chữ là Google tách hai thực thể.
    // Hồ sơ Google để chế độ "khu vực phục vụ" (ẩn địa chỉ) thì cũng để trống cả 4 ô ở đây.
    'address_locality' => env('SITE_ADDRESS_LOCALITY', ''),   // quận/huyện hoặc thành phố, vd "Cầu Giấy"
    'address_region' => env('SITE_ADDRESS_REGION', ''),       // tỉnh/thành, vd "Hà Nội"
    'postal_code' => env('SITE_POSTAL_CODE', ''),

    /*
    | Biểu tượng "Đã thông báo Bộ Công Thương" ở footer (website bán hàng/dịch vụ phải thông báo theo
    | NĐ 52/2013, sửa bởi NĐ 85/2021). Link là trang chi tiết hồ sơ trên online.gov.vn, lấy ở đoạn mã nhúng
    | được cấp khi hồ sơ đã DUYỆT — để trống thì ẩn hẳn: gắn huy hiệu khi chưa được duyệt là khai gian.
    | Logo chính thức cũng lấy từ đoạn mã đó, lưu vào `public/` theo đường dẫn bên dưới (không hotlink:
    | ảnh gốc là http, trang https sẽ chặn). Chưa có file thì footer hiện link chữ thay cho ảnh.
    */
    'moit_url' => env('SITE_MOIT_URL', ''),
    // Công tắc ẩn tạm mà vẫn giữ link hồ sơ trong .env (ẩn 17/11, hiện lại 14/12). Ẩn: SITE_MOIT_BADGE=false.
    'moit_badge' => (bool) env('SITE_MOIT_BADGE', true),
    'moit_logo' => env('SITE_MOIT_LOGO', 'images/da-thong-bao-bo-cong-thuong.png'),

    /*
    | Người biên soạn/duyệt nội dung các trang giới thiệu (E-E-A-T: Google và công cụ AI tin trang có tác giả rõ).
    | Chỉ điền NGƯỜI THẬT đã đồng ý đứng tên, vd "Nguyễn Văn A" + "Giáo viên Toán THCS, 10 năm kinh nghiệm".
    | Trống thì ghi "Đội ngũ biên soạn <brand>" và JSON-LD khai Organization — không bịa tên người.
    */
    'editor_name' => env('SITE_EDITOR_NAME', ''),
    'editor_title' => env('SITE_EDITOR_TITLE', ''),

    // Nút chat nổi ở các trang công khai (landing, gói học, hỗ trợ...). Để trống thì ẩn nút
    // tương ứng — KHÔNG bịa link, dán đúng URL Zalo/Facebook thật trước khi chạy production.
    // Zalo: https://zalo.me/<số điện thoại hoặc id OA> — lấy ở phần "Liên kết Zalo" của OA.
    // Facebook: https://m.me/<tên trang> — lấy ở phần cài đặt Messenger của trang.
    'zalo_url' => env('SITE_ZALO_URL', ''),
    'facebook_url' => env('SITE_FACEBOOK_URL', ''),

    /*
    | Link mạng xã hội hiện ở footer. Để trống thì ẩn đúng biểu tượng đó — KHÔNG bịa link,
    | dán đúng URL trang thật trước khi chạy production. Trang không tồn tại còn hại hơn là không có link.
    |
    | Khác với `facebook_url` ở trên: cái đó là link CHAT (m.me/...) cho nút nổi,
    | còn `social.facebook` là link TRANG (facebook.com/...).
    |
    | 'google' dùng cho hồ sơ Google Doanh nghiệp / Google Maps, không phải trang mạng xã hội —
    | đặt ở đây cho gọn vì chỗ hiển thị là một.
    |
    | Trang đã có thật thì ghi luôn làm mặc định (link công khai, không phải bí mật). Dùng `?:` chứ không phải
    | tham số thứ hai của env(): dòng `SITE_SOCIAL_X=` để trống trong .env trả về '' chứ không rơi về mặc định.
    */
    'social' => [
        'facebook' => env('SITE_SOCIAL_FACEBOOK') ?: 'https://www.facebook.com/hoctoanonline/',
        'youtube' => env('SITE_SOCIAL_YOUTUBE', ''),     // https://youtube.com/@<kênh>
        'tiktok' => env('SITE_SOCIAL_TIKTOK', ''),       // https://tiktok.com/@<tài khoản>
        'x' => env('SITE_SOCIAL_X') ?: 'https://x.com/hoctoanonlineai',
        'pinterest' => env('SITE_SOCIAL_PINTEREST') ?: 'https://www.pinterest.com/hoctoanonlineai/',
        'google' => env('SITE_SOCIAL_GOOGLE', ''),       // link hồ sơ Google Doanh nghiệp
    ],

    // IndexNow (Bing, Yandex, Seznam… — ChatGPT Search lấy kết quả từ chỉ mục Bing): đăng/sửa/xoá bài tin
    // tức là báo ngay thay vì chờ bot quét lại. Khoá là chuỗi tự đặt 8–128 ký tự [a-zA-Z0-9-], công khai ở
    // /indexnow-key.txt (bên nhận đọc để xác minh mình sở hữu miền). Để trống = tắt hẳn (local/test).
    // Chỉ gửi URL trang công khai, không có dữ liệu người dùng.
    'indexnow_key' => env('INDEXNOW_KEY', ''),

    // Tạm ẩn cổng theo vai trò: bỏ link + bài hướng dẫn, đăng ký trả 404, tài khoản vai trò đó không đăng nhập được,
    // thông báo theo dõi không gửi. Không xoá dữ liệu. Xem App\Support\RolePortal.
    'portals' => [
        'teacher' => (bool) env('TEACHER_PORTAL_ENABLED', true),
        'parent' => (bool) env('PARENT_PORTAL_ENABLED', false),
    ],

    // Số dòng mỗi trang ở khu quản trị (danh sách người dùng, giao dịch, hỗ trợ…).
    'per_page' => (int) env('SITE_PER_PAGE', 10),

    // Thời gian dự kiến hiện trên trang bảo trì khi bật bằng lệnh `php artisan down`.
    // Bật từ trang Quản trị thì lấy theo ô người bật tự nhập, không dùng giá trị này.
    'maintenance_eta' => env('DEPLOY_ETA', '15 phút'),

    /*
    | Google Analytics 4. Measurement ID là thông tin công khai (ai xem mã nguồn trang cũng thấy)
    | nên để thẳng trong repo, không phải loại phải giấu như key MoMo/OpenAI.
    |
    | Local và test để TRỐNG: lượt truy cập lúc dev không được làm bẩn số liệu thật.
    | Muốn thử ở local thì đặt GOOGLE_ANALYTICS_ID trong .env.
    |
    | Bật GA là có cookie phân tích của bên thứ ba → phải khai trong Chính sách bảo mật §3 và §8.
    */
    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID', env('APP_ENV') === 'production' ? 'G-QJDV1HXSGX' : ''),

    /*
    | Google Tag Manager. CẨN THẬN: nếu trong container GTM bạn cũng cấu hình một thẻ GA4 cùng
    | Measurement ID với `google_analytics_id` ở trên thì mỗi lượt xem trang bị đếm HAI LẦN.
    | Chọn một trong hai đường: hoặc để gtag.js ở đây, hoặc bỏ trống ID GA4 và khai GA4 bên trong GTM.
    */
    'google_tag_manager_id' => env('GOOGLE_TAG_MANAGER_ID', env('APP_ENV') === 'production' ? 'GTM-TR8MK5R8' : ''),

    // Thẻ xác minh Google Search Console — vô hại ở mọi môi trường, Google cần thấy nó trên domain thật.
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION', 'GuZkEv4BKbqG8cgzsFVFdNseP-XJOYhO6ki-g7CZ9Xk'),

    // GA4 Data API — đọc số liệu về hiện ngay trong Quản trị. Cần: property ID dạng SỐ (không phải G-XXXX),
    // và file khoá JSON của service account (được thêm vào GA4 với quyền Người xem). File khoá KHÔNG để trong repo.
    'ga_property_id' => env('GA_PROPERTY_ID', ''),
    'ga_credentials_path' => env('GA_CREDENTIALS_PATH', ''),

    // Link nhúng báo cáo Looker Studio (Chia sẻ → Nhúng báo cáo → URL nhúng) hiện ở Quản trị → Google Analytics.
    // Chỉ nhận https://lookerstudio.google.com/... — xem AnalyticsController. Trống = không hiện khung.
    'looker_studio_embed_url' => env('LOOKER_STUDIO_EMBED_URL', ''),

    // Ngày cập nhật hai trang pháp lý — sửa nội dung thì sửa luôn ngày này.
    'legal_updated_at' => env('SITE_LEGAL_UPDATED_AT', '29/10/2026'),

    // Nén HTML trả về (App\Http\Middleware\MinifyHtml) — bỏ khoảng trắng thừa, bỏ comment.
    // Mặc định TẮT: bật ở local/test làm "View source" khó đọc lúc debug UI. Bật ở production
    // qua .env, không sửa code. Không đụng <script>/<style>/<pre>/<textarea> hay response JSON/XML.
    'minify_html' => (bool) env('MINIFY_HTML', false),

];
