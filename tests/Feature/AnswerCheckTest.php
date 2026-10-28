<?php

use App\Models\AnswerCheck;
use App\Models\SourceChunk;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\LlmClient;

it('renders the citation desk for a guest', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Desk'));
});

it('seeds three fictional FAQ chunks and both sample answers', function () {
    $this->seed();

    expect(SourceChunk::query()->count())->toBe(3)
        ->and(AnswerCheck::query()->where('is_demo', true)->count())->toBe(2)
        ->and(AnswerCheck::query()->where('title', 'Fully grounded answer')->firstOrFail()->supported)->toBeTrue()
        ->and(AnswerCheck::query()->where('title', 'One unsupported claim')->firstOrFail()->supported)->toBeFalse();
});

it('binds the fake explanation client in tests', function () {
    expect(app(LlmClient::class))->toBeInstanceOf(FakeLlmClient::class);
});

it('accepts a guest citation check and returns a deterministic report', function () {
    $source = 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM.';

    $this->postJson(route('checks.store'), [
        'answer_text' => $source,
        'sources' => [$source],
    ])
        ->assertOk()
        ->assertJsonPath('supported', true)
        ->assertJsonPath('sentences.0.supported', true)
        ->assertJsonPath('sentences.0.source_index', 0)
        ->assertJsonPath('threshold', 0.42);

    expect(AnswerCheck::query()->count())->toBe(1);
});
