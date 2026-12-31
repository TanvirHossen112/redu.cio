<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLinkRequest extends FormRequest
{
    /**
     * Link creation is public; abuse is limited by rate limiting.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'url' => [
                'required',
                'string',
                'max:2048',
                Rule::url()->protocols(['http', 'https']),
                $this->rejectOwnHost(...),
            ],
            'alias' => [
                'nullable',
                'string',
                'min:3',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::notIn(config('shortener.reserved_aliases')),
                Rule::unique('links', 'code'),
            ],
            'expires_in_days' => [
                'nullable',
                'integer',
                'min:1',
                'max:'.config('shortener.max_ttl_days'),
                'prohibits:expires_at',
            ],
            'expires_at' => [
                'nullable',
                'date_format:Y-m-d',
                'after:today',
                'before_or_equal:'.now()->addDays((int) config('shortener.max_ttl_days'))->toDateString(),
            ],
            'idempotency_key' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Merge the Idempotency-Key header into the input so it is validated.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /**
     * Reject URLs pointing back at this application to prevent redirect loops.
     */
    private function rejectOwnHost(string $attribute, mixed $value, Closure $fail): void
    {
        $targetHost = parse_url((string) $value, PHP_URL_HOST);
        $applicationHosts = array_filter([$this->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);

        if (is_string($targetHost) && in_array(mb_strtolower($targetHost), array_map(mb_strtolower(...), $applicationHosts), true)) {
            $fail('The :attribute may not point to this shortener.');
        }
    }
}
