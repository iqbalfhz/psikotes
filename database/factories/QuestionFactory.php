<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->numberBetween(1, 20);
        $step = fake()->numberBetween(2, 9);
        $next = $start + 5 * $step;

        $values = fake()->shuffle([$next, $next + 1, $next - 1, $next + $step, $next + 2]);
        $options = array_combine(Question::OPTION_KEYS, array_map('strval', $values));

        return [
            'test' => 'penalaran-verbal',
            'body' => implode(', ', array_map(fn (int $index): int => $start + $index * $step, range(0, 4))).', …',
            'options' => $options,
            'answer' => array_search((string) $next, $options, true),
            'explanation' => "Setiap suku bertambah {$step}.",
            'is_active' => true,
        ];
    }

    /**
     * A question hidden from test sessions.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * A question that belongs to another test.
     */
    public function forTest(string $slug): static
    {
        return $this->state(['test' => $slug]);
    }
}
