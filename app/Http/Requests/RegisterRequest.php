<?php

// Student name: __________ | University ID: __________

namespace App\Http\Requests;

use App\Support\Register;
use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $register = new Register($this->route('register'));
        $id = $this->route('id');

        return $register->allowed('write') && (! $id || $register->editable($register->query()->findOrFail($id)));
    }

    public function rules(): array
    {
        $register = new Register($this->route('register'));
        $id = $this->route('id');
        $rules = [];
        foreach ($register->fields() as $field => $spec) {
            $optional = str_starts_with($spec, '?');
            $spec = ltrim($spec, '?');
            $rules[$field] = [$optional ? 'nullable' : 'required'];
            if (str_starts_with($spec, '@')) {
                $rules[$field][] = 'integer';
                $rules[$field][] = Rule::in(array_keys($register->options($field, $spec)));
            } elseif ($spec === 'password') {
                $rules[$field] = [$id ? 'nullable' : 'required', 'string', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()];
            } elseif (str_starts_with($spec, 'image')) {
                $rules[$field] = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.($spec === 'image5' ? 5119 : 2047)];
            } elseif (in_array($spec, ['adult', 'student_age'])) {
                $rules[$field][] = 'date';
                if ($spec === 'student_age') {
                    $rules[$field][] = 'before:'.today()->subYearsNoOverflow(17)->toDateString();
                } else {
                    $rules[$field][] = 'before_or_equal:'.today()->subYearsNoOverflow(18)->toDateString();
                    if (Department::where('module', 'lectures')->whereKey($this->integer('department_id'))->exists()) {
                        $rules[$field][] = 'after:'.today()->subYearsNoOverflow(61)->toDateString();
                    }
                }
            } else {
                foreach (explode('|', $spec) as $rule) {
                    $rules[$field][] = $rule === 'unique' ? Rule::unique($register->name, $field)->ignore($id) : $rule;
                }
            }
        }
        if (isset($rules['full_name'])) {
            $rules['full_name'][] = 'not_regex:/\p{N}/u';
        }
        if ($register->name === 'roles' && $id && $register->query()->whereKey($id)->value('level') === 'admin') {
            $rules['level'] = ['required', Rule::in(['admin'])];
        }
        if (isset($rules['user_id'])) {
            $rules['user_id'][] = Rule::unique('students', 'user_id')->ignore($id);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'full_name.not_regex' => 'Names cannot contain numbers.',
            'course_code.regex' => 'Use uppercase letters followed by three digits, for example CS101.',
            'birth_date.after' => 'Instructors must be 60 years old or younger.',
            'birth_date.before' => 'Students must be older than 17.',
        ];
    }
}
