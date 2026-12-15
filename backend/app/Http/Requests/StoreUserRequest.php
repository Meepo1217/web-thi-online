<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
        $this->merge([
            'name' => $this->input('name') ?? $this->input('fullname'),
            'class_room' => $this->input('class_room') ?? $this->input('classRoom'),
            'password_confirmation' => $this->input('password_confirmation') ?? $this->input('confirmPassword'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'fullname' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'student_code' => ['nullable', 'string', 'max:50', 'unique:users,student_code'],
            'class_room' => ['nullable', 'string', 'max:100'],
            'role' => ['required', 'string', Rule::in(self::ALLOWED_ROLES)],
            'gender' => ['nullable', 'string', Rule::in(['Nam', 'Nữ', 'Khác', 'male', 'female', 'other'])],
            'status' => ['nullable', 'string', Rule::in(['active', 'banned', 'pending'])],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập địa chỉ Email.',
            'email.email' => 'Địa chỉ Email không hợp lệ.',
            'email.unique' => 'Địa chỉ Email đã tồn tại.',
            'student_code.unique' => 'Mã sinh viên/giảng viên đã tồn tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu và xác nhận mật khẩu không khớp.',
            'avatar.image' => 'Ảnh đại diện phải là tệp hình ảnh.',
            'avatar.max' => 'Kích thước ảnh tối đa là 2MB.',
        ];
    }
}
