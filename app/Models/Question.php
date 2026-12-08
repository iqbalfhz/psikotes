<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['test', 'body', 'options', 'answer', 'explanation', 'is_active'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /**
     * Option keys shared by every multiple-choice question.
     *
     * @var list<string>
     */
    public const OPTION_KEYS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * Question text longer than this is set smaller on the take and result pages.
     */
    public const LONG_BODY_LENGTH = 80;

    /**
     * Options longer than this get a row each instead of sharing one.
     */
    public const LONG_OPTION_LENGTH = 24;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Only questions that may appear in a test session.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Only questions that belong to the given test slug from config/psikotes.php.
     */
    #[Scope]
    protected function forTest(Builder $query, string $slug): void
    {
        $query->where('test', $slug);
    }
}
