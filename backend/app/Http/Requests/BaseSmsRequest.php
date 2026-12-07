<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Maps camelCase JSON keys to canonical snake_case keys so Web Blade forms
     * and /api/v1 mobile payloads share the exact same FormRequest rules.
     *
     * @param  array<string, string>  $camelToSnake
     */
    protected function mergeCamelCaseAliases(array $camelToSnake): void
    {
        $merged = [];

        foreach ($camelToSnake as $camel => $snake) {
            if (! $this->has($snake) && $this->has($camel)) {
                $merged[$snake] = $this->input($camel);
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }
}
