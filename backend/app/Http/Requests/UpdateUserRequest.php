<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    private const ALLOWED_ROLES = [
        'super-admin',
        'admin',
        'teacher',
        'student',
        'Thí sinh',
        'Sinh viên',
        'Giảng viên',
        'Quản trị viên',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare input data so camelCase frontend fields work seamlessly with Laravel validation.
     */
    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('fullname') && ! $this->has('name')) {
            $merged['name'] = $this->input('fullname');
        }

        if ($this->has('classRoom') && ! $this->has('class_room')) {
            $merged['class_room'] = $this->input('classRoom');
        }

        $password = $this->input('password') ?? $this->input('newPassword');
        if ($password !== null && $password !== '') {
            $merged['password'] = $password;
            $merged['password_confirmation'] = $this->input('password_confirmation') ?? $this->input('confirmPassword');
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->route('id') ?? $this->route('user');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'student_code' => ['nullable', 'string', 'max:50', Rule::unique('users', 'student_code')->ignore($userId)],
            'class_room' => ['nullable', 'string', 'max:100'],
            'role' => ['sometimes', 'required', 'string', Rule::in(self::ALLOWED_ROLES)],
            'gender' => ['nullable', 'string', Rule::in(['Nam', 'Nữ', 'Khác', 'male', 'female', 'other'])],
            'status' => ['sometimes', 'required', 'string', Rule::in(['active', 'banned', 'pending'])],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.email' => 'Địa chỉ Email không hợp lệ.',
            'email.unique' => 'Địa chỉ Email đã tồn tại.',
            'student_code.unique' => 'Mã sinh viên/giảng viên đã tồn tại.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'avatar.image' => 'Ảnh đại diện phải là tệp hình ảnh.',
            'avatar.max' => 'Kích thước ảnh tối đa là 2MB.',
        ];
    }
}
