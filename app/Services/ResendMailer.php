<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ResendMailer
{
    public function send(string $from, string $to, string $subject, string $html, ?string $text = null, array $tags = [], array $cc = [], array $attachments = []): array
    {
        $key = config('services.resend.key');

        if (! $key) {
            throw new RuntimeException('Falta configurar RESEND_API_KEY en el archivo .env.');
        }

        $payload = array_filter([
            'from' => $from,
            'to' => [$to],
            'cc' => $cc ?: null,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
            'tags' => $tags,
            'attachments' => $attachments ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        $response = Http::withToken($key)
            ->withHeaders(['Idempotency-Key' => 'crm-netcamara-'.Str::uuid()])
            ->acceptJson()
            ->post('https://api.resend.com/emails', $payload);

        if ($response->failed()) {
            throw new RuntimeException($response->json('message') ?? $response->body());
        }

        return $response->json();
    }
}
