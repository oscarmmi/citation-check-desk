<?php

namespace Database\Seeders;

use App\Models\AnswerCheck;
use App\Models\SourceChunk;
use App\Services\Citations\CitationChecker;
use App\Services\Llm\FakeLlmClient;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $chunks = [
            [
                'title' => 'Hours and contact',
                'content' => 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM. Contact the support team by email at support@harbordesk.example.',
            ],
            [
                'title' => 'Appointments',
                'content' => 'Appointments at Harbor Desk can be booked by phone or email. The team confirms appointment requests during regular business hours.',
            ],
            [
                'title' => 'Changes and cancellations',
                'content' => 'Please cancel or reschedule a Harbor Desk booking at least 24 hours before the appointment. Contact the team by phone or email to make a change.',
            ],
        ];

        foreach ($chunks as $chunk) {
            SourceChunk::query()->updateOrCreate(['title' => $chunk['title']], $chunk);
        }

        $sources = SourceChunk::query()->orderBy('id')->pluck('content')->all();
        $examples = [
            [
                'title' => 'Fully grounded answer',
                'answer_text' => 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM. Appointments can be booked by phone or email. Please cancel or reschedule a booking at least 24 hours before the appointment.',
            ],
            [
                'title' => 'One unsupported claim',
                'answer_text' => 'Harbor Desk is open Monday through Friday from 9:00 AM to 5:00 PM. Harbor Desk guarantees every visitor a full refund within one business day.',
            ],
        ];

        $checker = new CitationChecker(new FakeLlmClient);
        foreach ($examples as $example) {
            $result = $checker->check($example['answer_text'], $sources);

            AnswerCheck::query()->updateOrCreate(
                ['title' => $example['title']],
                [
                    'answer_text' => $example['answer_text'],
                    'sources' => $sources,
                    'supported' => $result['supported'],
                    'unsupported_spans' => $result['unsupported_spans'],
                    'is_demo' => true,
                ],
            );
        }
    }
}
