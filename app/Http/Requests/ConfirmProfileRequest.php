<?php

namespace App\Http\Requests;

use App\Support\ProfileForm;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('job')->canBeViewedBy($this->user());
    }

    public function rules(ProfileForm $form): array
    {
        return $form->rules();
    }

    public function attributes(): array
    {
        return collect(app(ProfileForm::class)->fields())->map(fn ($f) => strtolower($f['label']))->all();
    }
}
