<?php

declare(strict_types=1);

namespace App\Modules\Search\Actions;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Search\Engines\SearchEngines;
use App\Modules\Search\Engines\SearchErrors;
use App\Modules\Search\Engines\TypesenseConnection;
use Illuminate\Support\Str;
use Throwable;

/**
 * The Typesense connection test on Settings → Search: every node answers, the
 * key is accepted, and it may do what the newsroom needs (create a
 * collection, index, search, point an alias). The test collection and alias
 * are always removed. A node that is down is a warning while the others
 * answer: the cluster still works without it.
 */
final readonly class TestSearchConnection
{
    public function __construct(private SearchEngines $engines) {}

    public function handle(TypesenseConnection $connection): CheckReport
    {
        $steps = [];
        $up = 0;

        foreach ($connection->nodes as $node) {
            $steps[] = $step = $this->node($connection->only($node), $node);
            $up += $step->result === CheckStep::PASSED ? 1 : 0;
        }

        if ($up === 0) {
            return $this->report($steps);
        }

        if ($up < count($connection->nodes)) {
            $steps = array_map(static fn (CheckStep $step): CheckStep => $step->result === CheckStep::FAILED ? new CheckStep($step->step, CheckStep::WARNING, $step->detail) : $step, $steps);
        }

        $client = $this->engines->connect($connection);
        $name = $connection->collection.'_check_'.Str::lower(Str::random(8));
        $created = false;

        try {
            $checks = [
                'key' => static fn (): mixed => $client->getCollections()->retrieve(),
                'write' => static function () use ($client, $name, &$created): void {
                    $client->getCollections()->create(['name' => $name, 'fields' => [['name' => 'headline', 'type' => 'string']]]);
                    $created = true;
                    $client->getCollections()->offsetGet($name)->getDocuments()->upsert(['id' => '1', 'headline' => 'Newsforge test']);
                },
                'search' => static function () use ($client, $name): ?string {
                    $result = $client->getCollections()->offsetGet($name)->getDocuments()->search(['q' => 'newsforge', 'query_by' => 'headline']);

                    if (is_numeric($result['found'] ?? null) && (int) $result['found'] > 0) {
                        return null;
                    }

                    $message = __('search.settings.errors.not_found');

                    return is_string($message) ? $message : 'not found';
                },
                'alias' => static function () use ($client, $name): void {
                    $client->getAliases()->upsert($name, ['collection_name' => $name]);
                    $client->getAliases()->offsetGet($name)->delete();
                },
            ];

            foreach ($checks as $step => $check) {
                $steps[] = $this->run($step, $check);

                if (end($steps)->result === CheckStep::FAILED) {
                    break;
                }
            }
        } finally {
            if ($created) {
                $steps[] = $this->run('cleanup', static fn (): mixed => $client->getCollections()->offsetGet($name)->delete());
            }
        }

        return $this->report($steps);
    }

    private function node(TypesenseConnection $connection, string $node): CheckStep
    {
        try {
            $health = $this->engines->connect($connection)->getHealth()->retrieve();
        } catch (Throwable $error) {
            return new CheckStep('node', CheckStep::FAILED, $node.': '.SearchErrors::describe($error));
        }

        $unhealthy = __('search.settings.errors.unhealthy');

        return ($health['ok'] ?? false) === true
            ? new CheckStep('node', CheckStep::PASSED, $node)
            : new CheckStep('node', CheckStep::FAILED, $node.': '.(is_string($unhealthy) ? $unhealthy : 'unhealthy'));
    }

    /** @param callable(): mixed $check returns an error message, or anything else when it passed */
    private function run(string $step, callable $check): CheckStep
    {
        try {
            $outcome = $check();
        } catch (Throwable $error) {
            return new CheckStep($step, CheckStep::FAILED, SearchErrors::describe($error, $step));
        }

        return is_string($outcome) ? new CheckStep($step, CheckStep::FAILED, $outcome) : new CheckStep($step, CheckStep::PASSED);
    }

    /** @param list<CheckStep> $steps */
    private function report(array $steps): CheckReport
    {
        return new CheckReport($steps, 'search.settings.steps');
    }
}
