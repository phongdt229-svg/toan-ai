<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Sự cố 21/11: `public/hot` lọt lên production → trang tải CSS/JS từ [::1]:5173. Ngoài local phải bỏ qua file này. */
class StrayHotFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_hot_file_is_ignored_outside_local(): void
    {
        $hot = public_path('hot');
        $existed = File::exists($hot);
        $original = $existed ? File::get($hot) : null;
        File::put($hot, 'http://[::1]:5173');

        try {
            $this->get(route('login'))->assertOk()->assertDontSee('5173', false);
        } finally {
            $existed ? File::put($hot, $original) : File::delete($hot);
        }
    }
}
