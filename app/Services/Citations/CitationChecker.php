<?php

namespace App\Services\Citations;

use App\Services\Llm\LlmClient;
use Throwable;

class CitationChecker
{
    /**
     * A sentence is supported when its cosine similarity to at least one source
     * chunk is >= 0.42 after stop-word removal and term-frequency weighting.
     */
    public const SIMILARITY_THRESHOLD = 0.42;

    private const STOP_WORDS = [
        'a', 'about', 'after', 'all', 'also', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'been', 'before', 'being',
        'but', 'by', 'can', 'could', 'did', 'do', 'does', 'for', 'from', 'had', 'has', 'have', 'he', 'her', 'here',
        'hers', 'him', 'his', 'how', 'i', 'if', 'in', 'into', 'is', 'it', 'its', 'just', 'may', 'me', 'might', 'more',
        'most', 'must', 'my', 'no', 'not', 'of', 'on', 'or', 'our', 'ours', 'out', 'over', 'she', 'should', 'so',
        'some', 'such', 'than', 'that', 'the', 'their', 'theirs', 'them', 'then', 'there', 'these', 'they', 'this',
        'those', 'through', 'to', 'too', 'under', 'up', 'us', 'was', 'we', 'were', 'what', 'when', 'where', 'which',
        'who', 'will', 'with', 'would', 'you', 'your', 'yours',
    ];

    public function __construct(private readonly LlmClient $llm) {}

    /**
     * @param  array<int, string>  $sources
     * @return array{supported: bool, sentences: array<int, array{sentence: string, supported: bool, score: float, source_index: int|null}>, unsupported_spans: array<int, array{sentence: string, score: float, explanation: string}>}
     */
    public function check(string $answer, array $sources): array
    {
        $sentences = $this->splitSentences($answer);
        $results = [];
        $unsupported = [];

        foreach ($sentences as $index => $sentence) {
            $score = 0.0;
            $bestSourceIndex = null;
            foreach ($sources as $sourceIndex => $source) {
                $sourceScore = $this->cosineSimilarity($sentence, $source);
                if ($sourceScore > $score) {
                    $score = $sourceScore;
                    $bestSourceIndex = $sourceIndex;
                }
            }

            $isSupported = $score >= self::SIMILARITY_THRESHOLD;
            $results[] = [
                'sentence' => $sentence,
                'supported' => $isSupported,
                'score' => round($score, 4),
                'source_index' => $isSupported ? $bestSourceIndex : null,
            ];

            if (! $isSupported) {
                $unsupported[] = [
                    'sentence' => $sentence,
                    'score' => round($score, 4),
                    'explanation' => 'No source chunk reached the required similarity threshold for this sentence.',
                ];
            }
        }

        try {
            $explanations = $this->llm->explainUnsupportedSpans($unsupported, $sources);
            foreach (array_keys($unsupported) as $index) {
                if (isset($explanations[$index]) && trim($explanations[$index]) !== '') {
                    $unsupported[$index]['explanation'] = $explanations[$index];
                }
            }
        } catch (Throwable) {
            // The deterministic decision and safe fallback explanation remain usable if Gemini times out.
        }

        return [
            'supported' => $unsupported === [],
            'sentences' => $results,
            'unsupported_spans' => $unsupported,
        ];
    }

    /** @return array<int, string> */
    private function splitSentences(string $answer): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim($answer), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(array_map('trim', $sentences ?: []), fn (string $sentence): bool => $sentence !== ''));
    }

    private function cosineSimilarity(string $left, string $right): float
    {
        $leftVector = $this->termFrequencies($left);
        $rightVector = $this->termFrequencies($right);

        if ($leftVector === [] || $rightVector === []) {
            return 0.0;
        }

        $dotProduct = 0;
        foreach ($leftVector as $term => $frequency) {
            $dotProduct += $frequency * ($rightVector[$term] ?? 0);
        }

        $leftMagnitude = sqrt(array_sum(array_map(fn (int $frequency): int => $frequency ** 2, $leftVector)));
        $rightMagnitude = sqrt(array_sum(array_map(fn (int $frequency): int => $frequency ** 2, $rightVector)));

        return $dotProduct / ($leftMagnitude * $rightMagnitude);
    }

    /** @return array<string, int> */
    private function termFrequencies(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);
        $terms = array_values(array_filter($matches[0], fn (string $term): bool => ! in_array($term, self::STOP_WORDS, true)));

        return array_count_values($terms);
    }
}
