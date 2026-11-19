<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $answers = collect($this->input('answers', []))
            ->map(function ($answer) {
                $answer['is_correct'] = filter_var($answer['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN);

                return $answer;
            })
            ->values()
            ->all();

        $this->merge(['answers' => $answers]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization is handled by the controller via policy
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unit_id'                    => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where(fn ($query) => $query->where('subject_id', $this->route('subject')->id)),
            ],
            'question_text'              => 'required|string|max:2000',
            'image'                      => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'points'                     => 'nullable|numeric|min:0',
            'answers'                    => 'required|array|min:2|max:6',
            'answers.*.text'             => 'required|string|max:500',
            'answers.*.is_correct'       => 'boolean',
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'question_text.required' => __('Question text is required.'),
            'answers.required'       => __('At least 2 answers are required.'),
            'answers.min'            => __('At least 2 answers are required.'),
            'answers.max'            => __('Maximum 6 answers allowed.'),
        ];
    }

    /**
     * Additional validation after the base rules pass.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $answers = $this->input('answers', []);
            $correctCount = collect($answers)->where('is_correct', true)->count();

            if ($correctCount < 1) {
                $validator->errors()->add('answers', __('At least one answer must be marked as correct.'));
            }
        });
    }
}
