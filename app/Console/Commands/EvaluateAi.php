<?php

namespace App\Console\Commands;

use App\Services\AiTicketService;
use App\Support\AiMeter;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Runs fixed examples against the real model, to see whether a prompt or model
 * change made the answers better or worse. It costs real API calls.
 */
class EvaluateAi extends Command
{
    protected $signature = 'ai:eval {--min=80 : Fail below this pass percentage} {--file=evals/cases.json}';

    protected $description = 'Score ticket triage and knowledge-base answers on fixed examples';

    public function handle(AiTicketService $ai): int
    {
        $cases = json_decode(file_get_contents(base_path($this->option('file'))), true, 512, JSON_THROW_ON_ERROR);
        $rows = [];

        AiMeter::for('eval', null, function () use ($ai, $cases, &$rows): void {
            foreach ($cases['triage'] as $case) {
                $rows[] = $this->score('triage', $case['name'], function () use ($ai, $case): array {
                    $result = $ai->analyze($case['title'], $case['description']);
                    $wrong = [];
                    foreach (['priority', 'sentiment'] as $field) {
                        if (! in_array($result[$field], $case[$field], true)) {
                            $wrong[] = "{$field}={$result[$field]}";
                        }
                    }
                    if (($case['arabic'] ?? false) && preg_match('/\p{Arabic}/u', $result['suggested_reply']) !== 1) {
                        $wrong[] = 'reply not Arabic';
                    }

                    return $wrong;
                });
            }

            foreach ($cases['answers'] as $case) {
                $rows[] = $this->score('answer', $case['name'], function () use ($ai, $cases, $case): array {
                    $result = $ai->answerFromKnowledgeBase($case['question'], [$cases['article']], preg_match('/\p{Arabic}/u', $case['question']) ? 'ar' : 'en');

                    return $result['found'] === $case['found'] ? [] : ['found='.var_export($result['found'], true)];
                });
            }
        });

        $this->table(['Type', 'Case', 'Result'], $rows);
        $passed = count(array_filter($rows, fn (array $row): bool => $row[2] === 'pass'));
        $percentage = $rows === [] ? 0 : (int) floor($passed * 100 / count($rows));
        $this->info("{$passed}/".count($rows)." passed ({$percentage}%)");

        return $percentage >= (int) $this->option('min') ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function score(string $type, string $name, callable $check): array
    {
        try {
            $wrong = $check();
        } catch (RuntimeException $exception) {
            $wrong = [$exception->getMessage()];
        }

        return [$type, $name, $wrong === [] ? 'pass' : 'FAIL: '.implode(', ', $wrong)];
    }
}
