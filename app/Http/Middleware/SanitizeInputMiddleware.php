<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeInputMiddleware
{
    protected array $ignoredFields = [
        'template',
        'email_template',
        'sms_template',
        'receipt_template',
        'quotation_template',
        'barcode_template',
        'custom_css',
        'html_content',
        'content',
        'terms_and_conditions',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();

        $input = $this->sanitize($input);

        $request->replace($input);

        return $next($request);
    }

    protected function sanitize(array $input): array
    {
        foreach ($input as $key => $value) {
            if (in_array($key, $this->ignoredFields, true)) {
                continue;
            }

            if (is_string($value)) {
                $input[$key] = $this->sanitizeString($value);
            } elseif (is_array($value)) {
                $input[$key] = $this->sanitize($value);
            }
        }

        return $input;
    }

    protected function sanitizeString(string $value): string
    {
        $trimmed = trim($value);

        $trimmed = strip_tags($trimmed);

        return $trimmed;
    }
}
