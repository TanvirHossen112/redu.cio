<?php

namespace App\Http\Requests;

use App\Models\Link;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class DestroyLinkRequest extends FormRequest
{
    /**
     * Only the holder of the link's delete token may delete it.
     */
    public function authorize(): bool
    {
        $link = $this->route('link');
        $deleteToken = (string) $this->input('delete_token');

        if ($link instanceof Link) {
            return $link->delete_token_hash !== null
                && Hash::check($deleteToken, $link->delete_token_hash);
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delete_token' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Accept the delete token from the X-Delete-Token header as well as the body.
     */
    protected function prepareForValidation(): void
    {
        if ($this->hasHeader('X-Delete-Token')) {
            $this->merge(['delete_token' => $this->header('X-Delete-Token')]);
        }
    }
}
