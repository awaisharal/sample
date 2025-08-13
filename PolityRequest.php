<?php

namespace App\Http\Requests;

use App\Models\Polity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PolityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

     /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'You must enter a name. Please try again',
            'name.max' => 'The name must be less than 100 characters. Please try again',
            'name.regex' => 'The name entered contains invalid characters. Only letters, hyphens and apostrophes are allowed. Please check the name and try again.',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     */
    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'max:100',
                'regex:/^[a-zA-Z\s\'\-]+$/',
                function ($attribute, $value, $fail): void {
                    // Case insensitive unique check
                    $exists = DB::table('polities')
                        ->whereRaw('LOWER(name) = ?', [strtolower($value)])
                        ->where('id', '!=', $this->route('polity') ? $this->route('polity')->id : 0)
                        ->exists();

                    if ($exists) {
                        $fail("'$value' already exists in the database. Please check the name and try again.");
                    }
                },
                function ($attribute, $value, $fail): void {
                    // Case insensitive first word match check
                    $firstWord = explode(' ', trim($value))[0];
                    $exists = DB::table('polities')
                        ->whereRaw('LOWER(name) LIKE ?', [strtolower($firstWord) . ' %'])
                        ->where('id', '!=', $this->route('polity') ? $this->route('polity')->id : 0)
                        ->exists();

                    if ($exists) {
                        $fail("$firstWord already exists in the database. Please check the name and try again.");
                    }
                },
                function ($attribute, $value, $fail): void {
                    // Check for disallowed words (case insensitive)
                    $disallowedWords = ['town', 'parish', 'county', 'parliament', 'assembly', 'mayoralty'];
                    $valueLower = strtolower($value);

                    foreach ($disallowedWords as $word) {
                        if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $valueLower)) {
                            $fail('The polity you create must be a city, district, borough or unitary council that maintains and and provides an electoral register. DO NOT create a polity that is a county, parish, or town council, the UK parliament, a devolved assembly or mayoralty.');
                            break;
                        }
                    }
                },
                function ($attribute, $value, $fail): void {
                    // Check if name ends with 'council' (case insensitive)
                    if (!preg_match('/council$/i', $value)) {
                        $fail("The polity name must end in 'Council'");
                    }
                },
            ],
        ];
    }
}
