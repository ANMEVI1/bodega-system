<?php

namespace App\Http\Middleware;

use App\Support\InputGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SanitizeAndGuardInputs
{
    /**
     * Fields exempted from HTML/SQL text sanitization (credentials, CSRF tokens, binary audio/files).
     *
     * @var array<int, string>
     */
    private const EXCEPT_KEYS = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'current_password',
        'audioBase64',
        'audio',
        'file',
        'image',
    ];

    /**
     * URL destination fields strictly validated by controller scheme allow-lists (http/https/#anchor).
     * Keep scheme strings intact so explicit validation errors are reported instead of silently blanking them.
     *
     * @var array<int, string>
     */
    private const URL_VALIDATED_KEYS = [
        'cta_url',
        'secondary_cta_url',
        'external_url',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $isMutating = in_array($request->method(), ['POST', 'PUT', 'PATCH'], true);
        $sqlErrors = [];

        // Always sanitize HTML/XSS from query parameters (GET searches stay 200 OK + parameterized escapeLike).
        $queryInput = $request->query->all();
        if ($queryInput !== []) {
            $sanitizedQuery = $this->sanitizeArray($queryInput, checkSqlInjection: false, sqlErrors: $sqlErrors);
            $request->query->replace($sanitizedQuery);
        }

        // On write operations (POST/PUT/PATCH), block SQL injection payloads (422) and sanitize HTML/XSS.
        if ($isMutating) {
            $bodyInput = $request->request->all();
            if ($bodyInput !== []) {
                $sanitizedBody = $this->sanitizeArray($bodyInput, checkSqlInjection: true, sqlErrors: $sqlErrors);
                if ($sqlErrors !== []) {
                    throw ValidationException::withMessages($sqlErrors);
                }

                $request->request->replace($sanitizedBody);
            }

            if ($request->isJson()) {
                $jsonPayload = $request->json()->all();
                if ($jsonPayload !== []) {
                    $sanitizedJson = $this->sanitizeArray($jsonPayload, checkSqlInjection: true, sqlErrors: $sqlErrors);
                    if ($sqlErrors !== []) {
                        throw ValidationException::withMessages($sqlErrors);
                    }

                    $request->json()->replace($sanitizedJson);
                }
            }
        }

        return $next($request);
    }

    /**
     * Recursively sanitize strings against HTML/XSS injection and optionally reject SQL injection patterns.
     *
     * @param  array<string|int, mixed>  $data
     * @param  array<string, string>  $sqlErrors
     * @return array<string|int, mixed>
     */
    private function sanitizeArray(array $data, bool $checkSqlInjection, array &$sqlErrors, string $prefix = ''): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $keyString = (string) $key;
            $dottedPath = $prefix === '' ? $keyString : $prefix.'.'.$keyString;

            if (in_array($keyString, self::EXCEPT_KEYS, true) || $value instanceof UploadedFile) {
                $result[$key] = $value;

                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitizeArray($value, $checkSqlInjection, $sqlErrors, $dottedPath);

                continue;
            }

            if (is_string($value)) {
                if ($checkSqlInjection && InputGuard::containsSqlInjection($value)) {
                    $sqlErrors[$dottedPath] = 'Entrada rechazada por seguridad: se detectaron patrones no permitidos (inyección SQL).';
                }

                $sanitized = in_array($keyString, self::URL_VALIDATED_KEYS, true)
                    ? InputGuard::cleanText(strip_tags($value))
                    : InputGuard::sanitizeHtml($value);
                $result[$key] = $sanitized === '' ? null : $sanitized;

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
