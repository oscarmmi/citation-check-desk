<?php

namespace App\Services\Llm;

class FakeLlmClient implements LlmClient
{
    public function explainUnsupportedSpans(array $unsupportedSpans, array $sources): array
    {
        $explanations = [];

        foreach ($unsupportedSpans as $index => $span) {
            $explanations[$index] = 'No source chunk reached the required similarity threshold for this sentence.';
        }

        return $explanations;
    }
}
