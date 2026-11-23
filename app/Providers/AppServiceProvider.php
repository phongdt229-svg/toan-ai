<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Admin\MaintenanceModeService;
use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\Providers\FakeProvider;
use App\Services\AI\Providers\OpenAiProvider;
use App\Services\FamilyPlanService;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\PaymentGatewayManager;
use App\Support\DiagnosticDebug;
use App\Support\HtmlSanitizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Đặt đầu tiên: lỗi xảy ra ở bất kỳ đâu sau đó đều được vẽ thành trang debug cho người gỡ lỗi.
        // Request đã gắn vào container trước khi Kernel nạp provider, nên đọc cookie được ở đây.
        if ($this->app->bound('request')
            && DiagnosticDebug::allows($this->app->make('request'), $this->app['config']->get('app.diag_token'))) {
            $this->app['config']->set('app.debug', true);
        }

        // Khởi tạo HTMLPurifier khá nặng — dùng chung một instance cho cả request.
        $this->app->singleton(HtmlSanitizer::class);

        // Singleton để test lấy đúng instance FakeProvider mà service đang dùng (push/calls).
        $this->app->singleton(FakeProvider::class);

        $this->app->singleton(AiProviderInterface::class, function ($app) {
            $config = $app['config']['ai'];

            return match ($config['provider']) {
                'openai' => new OpenAiProvider(
                    apiKey: $config['openai']['api_key'],
                    model: $config['openai']['model'],
                    baseUrl: $config['openai']['base_url'],
                    timeout: $config['openai']['timeout'],
                ),
                default => $app->make(FakeProvider::class),
            };
        });

        // Cổng thanh toán (§20) — cổng mặc định; chọn cổng theo đơn thì đi qua PaymentGatewayManager.
        // `fake` chỉ dùng ở local/testing — production luôn gọi cổng thật.
        $this->app->bind(PaymentGatewayInterface::class, fn ($app) => $app->make(PaymentGatewayManager::class)->get(
            $app->make(PaymentGatewayManager::class)->default()
        ));
    }

    public function boot(): void
    {
        // MariaDB 10.4 + utf8mb4: index tối đa 767 byte → giới hạn string mặc định 191.
        Schema::defaultStringLength(191);

        // `public/hot` chỉ có khi `npm run dev` đang chạy — lỡ đóng vào zip deploy thì Laravel lấy CSS/JS từ
        // [::1]:5173 (máy người xem) và cả site trắng trơn, không bấm được gì (sự cố 21/11). Ngoài local, mặc kệ file đó.
        if (! $this->app->isLocal()) {
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }

        // Local: nổ ngay khi lazy loading / gán field ngoài fillable — bắt N+1 từ sớm.
        Model::shouldBeStrict($this->app->isLocal());

        Paginator::useBootstrapFive();

        // Lưới an toàn (§11): APP_DEBUG=true ở production làm trang lỗi lộ đường dẫn, biến môi trường và câu SQL.
        // Quên đổi .env sau khi copy từ máy dev là lỗi rất dễ gặp — ép tắt và báo động thay vì để lộ.
        if ($this->app->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
            Log::critical('APP_DEBUG=true ở production — đã tự ép tắt. Sửa .env rồi chạy php artisan config:cache.');
        }

        // Mỗi lượt AI tốn tiền thật — chặn bấm liên tục. Quota theo ngày kiểm riêng ở AiUsageGuard.
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip())
            ->response(fn () => response()->json([
                'success' => false,
                'message' => 'Bạn hỏi hơi nhanh, đợi một chút rồi hỏi tiếp nhé.',
                'reason' => 'rate_limited',
            ], 429)));

        // Trần chung cho mọi request web/api: đủ rộng cho người dùng thật (autosave làm bài ~1 lần/giây),
        // chặn script cào dữ liệu. Theo user khi đã đăng nhập để nhiều học sinh chung IP trường không bị chặn oan.
        RateLimiter::for('global', fn (Request $request) => $request->user()
            ? Limit::perMinute(300)->by('u'.$request->user()->id)
            : Limit::perMinute(240)->by('ip'.$request->ip()));

        // Production sau proxy HTTPS: sinh link https (route(), asset()) dù PHP thấy request là http.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Cookie bỏ qua trang bảo trì phải để nguyên văn: middleware kiểm nó nằm ở tầng global,
        // chạy trước cả EncryptCookies nên không giải mã được. Bản thân Laravel cũng cấp cookie này
        // không mã hoá — nội dung chỉ là HMAC theo mã bỏ qua, không chứa gì nhạy cảm.
        EncryptCookies::except(MaintenanceModeService::BYPASS_COOKIE);

        $this->registerRelationGates();
        $this->registerPermissionGates();
    }

    /**
     * Mỗi permission trong DB thành một Gate cùng tên → dùng được `can:lesson.create`.
     * Admin bỏ qua mọi kiểm tra permission (nhưng Policy vẫn chạy nếu tự viết).
     */
    private function registerPermissionGates(): void
    {
        Gate::before(fn ($user) => $user->hasRole(Role::ADMIN) ? true : null);

        try {
            // Tránh vỡ khi chạy migrate lần đầu hoặc DB chưa sẵn sàng.
            if (! Schema::hasTable('permissions')) {
                return;
            }

            $names = Cache::remember(
                'rbac.permission_names',
                now()->addHour(),
                fn () => Permission::pluck('name')->all(),
            );
        } catch (QueryException) {
            return;
        }

        foreach ($names as $permission) {
            Gate::define($permission, fn ($user) => $user->hasPermission($permission));
        }
    }

    /** Gate theo quan hệ (không phải permission trong DB) — đặt TRƯỚC khi đọc bảng permissions để luôn có. */
    private function registerRelationGates(): void
    {
        // Lịch học (D-01): chính học sinh, hoặc phụ huynh ĐÃ liên kết. Giáo viên không đặt lịch ở nhà cho học sinh.
        Gate::define('manage-study-schedule', fn (User $actor, User $student) => $student->isStudent()
            && ($actor->is($student) || $actor->isParentOf($student)));

        // Gói gia đình: chủ gói, người trả tiền (quản trị đã qua Gate::before) gỡ được thành viên; thành viên tự rời được.
        Gate::define('manage-family-member', fn (User $actor, Subscription $subscription, User $member) => $actor->id === $member->id
            || app(FamilyPlanService::class)->canManage($actor, $subscription));
    }
}
