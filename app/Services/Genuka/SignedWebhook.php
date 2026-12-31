<?php

declare(strict_types=1);

namespace App\Services\Genuka;

final class SignedWebhook
{
    /** Genuka signs {"event":…,"entity":…} and appends the signature as the last key. */
    private const SIGNATURE_TAIL = '/,"signature":"([0-9a-f]{64})"\}\s*$/D';

    /**
     * The webhook as type, data and company_id, or null when Genuka did not sign it.
     * The raw body is checked, never a re-encoded one.
     *
     * @return array{type: string, data: array<string, mixed>, company_id: ?string}|null
     */
    public static function read(string $rawBody, string $clientSecret): ?array
    {
        if ($clientSecret === '' || ! preg_match(self::SIGNATURE_TAIL, $rawBody, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $signed = substr($rawBody, 0, $match[0][1]).'}';
        if (! hash_equals(hash_hmac('sha256', $signed, $clientSecret), $match[1][0])) {
            return null;
        }

        $body = json_decode($rawBody, true) ?? [];
        $type = (string) ($body['event'] ?? '');
        $data = (array) ($body['entity'] ?? []);

        return [
            'type' => $type,
            'data' => $data,
            'company_id' => $body['company_id'] ?? $data['company_id'] ?? (str_starts_with($type, 'company.') ? $data['id'] ?? null : null),
        ];
    }
}
