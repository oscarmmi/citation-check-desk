<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnswerCheck extends Model
{
    protected $fillable = [
        'title',
        'answer_text',
        'sources',
        'supported',
        'unsupported_spans',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'supported' => 'boolean',
            'unsupported_spans' => 'array',
            'is_demo' => 'boolean',
        ];
    }
}
