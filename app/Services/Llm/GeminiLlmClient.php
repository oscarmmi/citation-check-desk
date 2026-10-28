<?php

namespace App\Services\Llm;

use Illuminate\Support\Facades\Http;

class GeminiLlmClient implements LlmClient
{
    public function __construct(private readonly string $apiKey) {}

    public function explainUnsupportedSpans(array $unsupportedSpans, array $sources): array
    {
        if ($unsupportedSpans === []) {
            return [];
        }

        $response = Http::acceptJson()
            ->timeout(12)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.$this->apiKey, [
                'contents' => [[
                    'parts' => [[
                        'text' => $this->buildPrompt($unsupportedSpans, $sources),
                    ]],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.1,
                ],
            ]);

        if (! $response->successful()) {
            return [];
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text)) {
            return [];
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            return [];
        }

        $explanations = [];
        foreach (array_keys($unsupportedSpans) as $index) {
            $explanation = $decoded[(string) $index] ?? $decoded[$index] ?? null;
            if (is_string($explanation) && trim($explanation) !== '') {
                $explanations[$index] = mb_substr(trim($explanation), 0, 500);
            }
        }

        return $explanations;
    }

    /**
     * @param  array<int, array{sentence: string, score: float}>  $unsupportedSpans
     * @param  array<int, string>  $sources
     */
    private function buildPrompt(array $unsupportedSpans, array $sources): string
    {
        return "Explain briefly why each sentence below is not clearly supported by the provided source chunks. The deterministic checker has already made that decision; do not change it or claim a sentence is supported. Return a JSON object mapping each numeric sentence index to one concise explanation.\n\nSources:\n".json_encode($sources, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n\nUnsupported sentences:\n".json_encode($unsupportedSpans, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
