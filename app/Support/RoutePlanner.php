<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Suggests a sensible order for a mechanic's committed jobs (Accepted / In Progress), so jobs that are
 * close to each other are done together instead of zig-zagging across town.
 *
 *   1. the job that is In Progress is always first
 *   2. jobs that already have a schedule follow, by date and time (they are promises to clients)
 *   3. unscheduled jobs are chained "nearest next" starting from the last stop
 *      (urgent jobs are chained first, then the rest)
 *
 * Consecutive stops that are close (<= 2 km, e.g. same barangay) are grouped into a "batch" so the
 * mechanic can give them one time window.
 */
class RoutePlanner
{
    public const BATCH_KM = 2.0;

    /** @return array<int, array{booking: Booking, leg: array, kind: string, first: bool, batch: int}> */
    public static function plan(User $mechanic, Collection $jobs): array
    {
        $ordered = [];
        $current = $mechanic;   // we "travel" from the mechanic's own address

        $push = function (Booking $job, string $kind) use (&$ordered, &$current) {
            $ordered[] = [
                'booking' => $job,
                'leg' => Proximity::between($current, $job->client),
                'kind' => $kind,
                'first' => count($ordered) === 0,
                'batch' => 1,
            ];
            $current = $job->client;
        };

        $ongoing = $jobs->where('status', 'in_progress')->sortBy('id');
        $rest = $jobs->where('status', '!=', 'in_progress');

        $scheduled = $rest->filter(fn ($j) => $j->scheduled_date)
            ->sortBy(fn ($j) => $j->scheduled_date->format('Y-m-d') . ' ' . substr((string) ($j->scheduled_from ?? '00:00'), 0, 5))
            ->values();

        $unscheduled = $rest->reject(fn ($j) => $j->scheduled_date)->values();

        foreach ($ongoing as $job) {
            $push($job, 'ongoing');
        }

        foreach ($scheduled as $job) {
            $push($job, 'scheduled');
        }

        foreach ([true, false] as $urgent) {
            $pool = $unscheduled->filter(fn ($j) => ($j->priority === 'urgent') === $urgent)->values();

            while ($pool->isNotEmpty()) {
                $from = $current;

                $next = $pool->sort(fn ($a, $b) =>
                    [Proximity::between($from, $a->client)['km'], $a->priorityRank(), $a->id]
                    <=> [Proximity::between($from, $b->client)['km'], $b->priorityRank(), $b->id]
                )->first();

                $push($next, 'suggested');
                $pool = $pool->reject(fn ($j) => $j->id === $next->id)->values();
            }
        }

        // number the batches: a new batch starts whenever the next stop is far from the previous one
        $batch = 1;
        foreach ($ordered as $i => &$stop) {
            if ($i > 0 && $stop['leg']['km'] > self::BATCH_KM) {
                $batch++;
            }
            $stop['batch'] = $batch;
        }
        unset($stop);

        return $ordered;
    }
}
