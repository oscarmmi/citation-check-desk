<?php

namespace App\Http\Controllers;

use App\Models\AnswerCheck;
use App\Models\SourceChunk;
use App\Services\Citations\CitationChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AnswerCheckController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Desk', [
            'sourceChunks' => SourceChunk::query()->orderBy('id')->get(['id', 'title', 'content']),
            'examples' => AnswerCheck::query()
                ->where('is_demo', true)
                ->orderBy('id')
                ->get(['id', 'title', 'answer_text', 'sources', 'supported', 'unsupported_spans']),
        ]);
    }

    public function store(Request $request, CitationChecker $checker): JsonResponse
    {
        $validated = $request->validate([
            'answer_text' => ['required', 'string', 'max:10000'],
            'sources' => ['required', 'array', 'min:1', 'max:10'],
            'sources.*' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $result = $checker->check($validated['answer_text'], $validated['sources']);

            $check = AnswerCheck::query()->create([
                'answer_text' => $validated['answer_text'],
                'sources' => $validated['sources'],
                'supported' => $result['supported'],
                'unsupported_spans' => $result['unsupported_spans'],
            ]);

            return response()->json([
                'id' => $check->id,
                'supported' => $result['supported'],
                'sentences' => $result['sentences'],
                'unsupported_spans' => $result['unsupported_spans'],
                'sentence_count' => count($result['sentences']),
                'threshold' => CitationChecker::SIMILARITY_THRESHOLD,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The check could not be saved. Please try again.',
            ], 503);
        }
    }
}
