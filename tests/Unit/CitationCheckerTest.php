<?php

use App\Services\Citations\CitationChecker;
use App\Services\Llm\FakeLlmClient;

it('marks a fully grounded answer as supported', function () {
    $checker = new CitationChecker(new FakeLlmClient);
    $source = 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM.';
    $answer = 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM.';

    $result = $checker->check($answer, [$source]);

    expect($result['supported'])->toBeTrue()
        ->and($result['sentences'])->toHaveCount(1)
        ->and($result['sentences'][0]['supported'])->toBeTrue()
        ->and($result['unsupported_spans'])->toBeEmpty();
});

it('flags a hallucinated sentence while retaining the grounded sentence', function () {
    $checker = new CitationChecker(new FakeLlmClient);
    $source = 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM.';
    $answer = 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM. Harbor Desk guarantees every visitor a full refund within one business day.';

    $result = $checker->check($answer, [$source]);

    expect($result['supported'])->toBeFalse()
        ->and($result['sentences'])->toHaveCount(2)
        ->and($result['sentences'][0]['supported'])->toBeTrue()
        ->and($result['sentences'][1]['supported'])->toBeFalse()
        ->and($result['unsupported_spans'])->toHaveCount(1)
        ->and($result['unsupported_spans'][0]['sentence'])->toContain('full refund');
});

it('uses the documented cosine similarity threshold', function () {
    expect(CitationChecker::SIMILARITY_THRESHOLD)->toBe(0.42);
});
