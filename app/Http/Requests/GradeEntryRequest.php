<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GradeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $this->routeIs('teaching.mark')
            ? $user->allows('lectures', 'write')
            : $user->allows('exams', 'write');
    }

    public function rules(): array
    {
        return [
            'grade' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }
}
