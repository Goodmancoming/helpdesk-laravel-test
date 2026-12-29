<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient
{
    /**
     * @param  array<int, array{role: string, parts: array<int, array<string, string>>}>  $contents
     */
    public function generateText(array $contents, string $systemInstruction, int $maxOutputTokens = 700): string
    {
        $apiKey = config('services.gemini.api_key');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $url = rtrim((string) config('services.gemini.url'), '/')
            .'/models/'.config('services.gemini.model').':generateContent?key='.urlencode($apiKey);

        $response = Http::acceptJson()
            ->timeout(120)
            ->retry(
                [500, 1500],
                when: fn (\Throwable $exception): bool => $exception instanceof RequestException
                    && in_array($exception->response->status(), [429, 500, 502, 503, 504], true),
                throw: false,
            )
            ->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemInstruction]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => $maxOutputTokens,
                ],
            ]);

        if ($response->failed()) {
            $message = data_get($response->json(), 'error.message');
            $reason = 'Gemini API request failed with status '.$response->status();

            if (is_string($message) && $message !== '') {
                $reason .= ': '.mb_substr($message, 0, 500);
            }

            throw new RuntimeException($reason.'.');
        }

        $text = collect(data_get($response->json(), 'candidates.0.content.parts', []))
            ->pluck('text')
            ->filter(fn (mixed $part): bool => is_string($part))
            ->implode("\n");

        if ($text === '') {
            throw new RuntimeException('Gemini API returned no text.');
        }

        return $text;
    }
}
