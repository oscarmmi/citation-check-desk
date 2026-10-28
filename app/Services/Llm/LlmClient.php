<?php

namespace App\Services\Llm;

interface LlmClient
{
    /**
     * Return optional explanations keyed by unsupported span index.
     * The client must never decide whether a span is supported.
     *
     * @param  array<int, array{sentence: string, score: float}>  $unsupportedSpans
     * @param  array<int, string>  $sources
     * @return array<int, string>
     */
    public function explainUnsupportedSpans(array $unsupportedSpans, array $sources): array;
}
