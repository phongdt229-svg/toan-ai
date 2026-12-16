<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\ConfigRefreshService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

/** Nút "Làm mới cấu hình" ở Quản trị → Bảo trì: thay cho SSH chạy optimize:clear + optimize sau khi sửa .env. */
class ConfigRefreshTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $this->admin->assignRole(Role::ADMIN);
    }

    public function test_admin_sees_the_button_and_refresh_clears_without_touching_app_cache(): void
    {
        Cache::put('du-lieu-dang-dung', 'giu-nguyen', 600);

        $this->actingAs($this->admin)->get(route('admin.maintenance.edit'))
            ->assertOk()->assertSee('data-refresh-config', false)->assertSee('Làm mới cấu hình');

        $this->actingAs($this->admin)->post(route('admin.maintenance.refresh-config'))
            ->assertRedirect(route('admin.maintenance.edit'))
            ->assertSessionHas('status');

        // Không chạy cache:clear — throttle, bản xem trước nhập đề… vẫn còn.
        $this->assertSame('giu-nguyen', Cache::get('du-lieu-dang-dung'));
        $this->assertTrue(AuditLog::where('action', 'config.refreshed')->exists());
        // Test (không phải production) thì không dựng lại cache — không để lại bootstrap/cache/config.php.
        $this->assertFileDoesNotExist(base_path('bootstrap/cache/config.php'));
    }

    public function test_production_rebuilds_caches_in_order(): void
    {
        $calls = [];
        Artisan::shouldReceive('call')->andReturnUsing(function (string $command) use (&$calls) {
            $calls[] = $command;

            return 0;
        });

        app(ConfigRefreshService::class)->refresh($this->admin, rebuild: true);

        $this->assertSame([
            'config:clear', 'route:clear', 'view:clear', 'event:clear', 'clear-compiled',
            'config:cache', 'route:cache', 'view:cache', 'event:cache',
        ], $calls);
    }

    public function test_failed_rebuild_leaves_the_site_uncached_and_reports_the_error(): void
    {
        $calls = [];
        Artisan::shouldReceive('call')->andReturnUsing(function (string $command) use (&$calls) {
            $calls[] = $command;

            return $command === 'route:cache' ? 1 : 0;
        });
        Artisan::shouldReceive('output')->andReturn('Unable to prepare route');

        try {
            app(ConfigRefreshService::class)->refresh($this->admin, rebuild: true);
            $this->fail('Phải báo lỗi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('route:cache', $e->getMessage());
        }

        // Sau lệnh lỗi phải dọn lại từ đầu, không để config cache dựng dở.
        $this->assertSame('config:clear', $calls[array_search('route:cache', $calls, true) + 1]);
        $this->assertSame('clear-compiled', end($calls));
    }

    public function test_only_admins_can_refresh(): void
    {
        $teacher = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $teacher->assignRole(Role::TEACHER);

        $this->actingAs($teacher)->post(route('admin.maintenance.refresh-config'))->assertForbidden();
        auth()->logout();
        $this->post(route('admin.maintenance.refresh-config'))->assertRedirect(route('login'));
    }
}
