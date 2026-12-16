<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Nút "Làm mới cấu hình" — không có dữ liệu gửi lên, chỉ chặn người không phải quản trị. */
class RefreshConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [];
    }
}
