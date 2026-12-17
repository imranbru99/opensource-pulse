<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Models\Repository;
use App\Models\RepositoryMetric;

final class CsvExporter
{
    public function exportMetricsCsv(Repository $repository, int $windowDays = 90, bool $excludeBots = true): string
    {
        $metrics = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('window_days', $windowDays)
            ->where('exclude_bots', $excludeBots)
            ->orderBy('metric_key')
            ->get();

        $defs = RepositoryReportDataService::metricDefinitions();
        $stream = fopen('php://temp', 'r+');
        assert($stream !== false);

        fputcsv($stream, ['repository', 'metric_key', 'label', 'window_days', 'exclude_bots', 'value', 'value_p75', 'sample_size', 'computed_at']);

        foreach ($metrics as $m) {
            fputcsv($stream, [
                $repository->full_name,
                $m->metric_key,
                $defs[$m->metric_key]['label'] ?? $m->metric_key,
                $m->window_days,
                $m->exclude_bots ? 'true' : 'false',
                $m->value !== null ? (string) $m->value : 'Not enough data',
                $m->value_p75 !== null ? (string) $m->value_p75 : '',
                $m->sample_size,
                $m->computed_at->toIso8601String(),
            ]);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
