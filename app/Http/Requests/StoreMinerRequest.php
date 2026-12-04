<?php

namespace App\Http\Requests;

use App\Rules\StratumPoolUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMinerRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'ip_address' => ['required', 'string', 'max:45', 'ip'],
            'pool_url' => ['required', 'string', 'max:255', new StratumPoolUrl],
            'worker_name' => ['required', 'string', 'max:255'],
        ];
    }
}
