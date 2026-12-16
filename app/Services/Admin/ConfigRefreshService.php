<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Nút "Làm mới cấu hình" ở Quản trị → Bảo trì: thay cho việc SSH vào chạy `php artisan optimize:clear && optimize`
 * sau khi sửa `.env` hay upload code mới.
 *
 * Cố ý KHÔNG chạy `optimize:clear` nguyên gói: lệnh đó gồm `cache:clear`, xoá luôn dữ liệu đang dùng trong cache
 * (bộ đếm throttle, bản xem trước nhập đề Word của giáo viên, số liệu dashboard…). Ở đây chỉ dọn những thứ dựng từ
 * code + `.env`: config, route, view, event, file compiled.
 */
class ConfigRefreshService
{
    /** Dọn trước, dựng lại sau — thứ tự quan trọng: dựng trên cache cũ là giữ nguyên giá trị cũ. */
    private const CLEAR = ['config:clear', 'route:clear', 'view:clear', 'event:clear', 'clear-compiled'];

    private const REBUILD = ['config:cache', 'route:cache', 'view:cache', 'event:cache'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  bool|null  $rebuild  null = dựng lại cache khi không ở local (local để trống cho sửa `.env` là ăn ngay)
     * @return list<string> các lệnh đã chạy
     *
     * @throws RuntimeException thông báo hiện thẳng cho quản trị
     */
    public function refresh(User $admin, ?bool $rebuild = null): array
    {
        $rebuild ??= ! app()->isLocal() && ! app()->runningUnitTests();
        $ran = [];

        foreach (self::CLEAR as $command) {
            $this->run($command);
            $ran[] = $command;
        }

        if ($rebuild) {
            try {
                foreach (self::REBUILD as $command) {
                    $this->run($command);
                    $ran[] = $command;
                }
            } catch (RuntimeException $e) {
                // Cache dựng dở (vd config xong mà route lỗi) còn tệ hơn không có cache: dọn sạch để site chạy
                // thẳng từ `.env` + code, chậm hơn chút nhưng đúng.
                foreach (self::CLEAR as $command) {
                    Artisan::call($command);
                }
                $this->audit->log('config.refresh_failed', null, null, ['by' => $admin->name, 'error' => $e->getMessage()]);

                throw new RuntimeException($e->getMessage().' Đã dọn cache — site đang chạy không cache, vẫn hoạt động bình thường.');
            }
        }

        // Upload file PHP mới lên hosting có OPcache: không reset thì worker PHP còn chạy bản cũ tới khi tự hết hạn.
        if (function_exists('opcache_reset') && ! app()->runningUnitTests()) {
            @opcache_reset();
        }

        $this->audit->log('config.refreshed', null, null, ['by' => $admin->name, 'commands' => $ran]);

        return $ran;
    }

    private function run(string $command): void
    {
        if (Artisan::call($command) !== 0) {
            $output = trim(Artisan::output());

            throw new RuntimeException("Lệnh {$command} lỗi".($output !== '' ? ': '.mb_strimwidth($output, 0, 300, '…') : '.'));
        }
    }
}
