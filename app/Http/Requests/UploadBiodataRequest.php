<?php

namespace App\Http\Requests;

use App\Support\UsageLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadBiodataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = config('agent.upload.max_mb') * 1024;

        return [
            'biodata' => ['required', 'file', 'mimes:' . implode(',', config('agent.upload.mimes')), "max:$maxKb"],
            'consent' => ['accepted'],
            'model' => ['nullable', 'in:' . implode(',', array_keys(config('agent.models')))],
        ];
    }

    public function after(UsageLimit $limits): array
    {
        return [
            function (Validator $validator) use ($limits) {
                if ($reason = $limits->blockReason($this->user())) {
                    $validator->errors()->add('biodata', $reason);
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'biodata.required' => 'Please choose a biodata file.',
            'biodata.mimes' => 'Only PDF, Word (.docx), text (.txt) or photo (JPG, PNG) files are supported.',
            'biodata.max' => 'The file is too large. Maximum size is ' . config('agent.upload.max_mb') . ' MB.',
            'consent.accepted' => 'Please allow the AI to read your biodata.',
        ];
    }
}
