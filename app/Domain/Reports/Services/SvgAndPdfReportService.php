<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Domain\Metrics\Enums\HealthStatus;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use Dompdf\Dompdf;
use Dompdf\Options;
use enshrined\svgSanitize\Sanitizer as SvgSanitizer;

final class SvgAndPdfReportService
{
    public function renderScoreBadgeSvg(Repository $repository): string
    {
        $score = $repository->currentHealthScore;
        $label = 'Pulse Score';

        if ($repository->is_archived || $score?->status === HealthStatus::Archived) {
            $value = 'Archived';
            $color = '#64748b';
        } elseif ($score === null || $score->status === HealthStatus::InsufficientData || $score->overall_score === null) {
            $value = 'Insufficient data';
            $color = '#64748b';
        } else {
            $num = (int) round($score->overall_score);
            $value = $score->maintenance_mode ? "{$num}/100 (Maint.)" : "{$num}/100";
            $color = $num >= 75 ? '#059669' : ($num >= 50 ? '#d97706' : '#e11d48');
        }

        return $this->buildFlatBadgeSvg($label, $value, $color);
    }

    public function renderReleaseAgeBadgeSvg(Repository $repository): string
    {
        $days = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('metric_key', 'days_since_last_release')
            ->where('window_days', 90)
            ->where('exclude_bots', true)
            ->value('value');

        if ($days === null) {
            return $this->buildFlatBadgeSvg('Last Release', 'No releases', '#64748b');
        }

        $d = (int) round((float) $days);
        $value = $d === 0 ? 'today' : "{$d}d ago";
        $color = $d <= 90 ? '#059669' : ($d <= 180 ? '#d97706' : '#e11d48');

        return $this->buildFlatBadgeSvg('Last Release', $value, $color);
    }

    /** @param array<string, mixed> $reportData */
    public function renderPdfReport(Repository $repository, array $reportData): string
    {
        $html = view('reports.pdf', [
            'repository' => $repository,
            'report' => $reportData,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function renderOgPng(Repository $repository): string
    {
        $width = 1200;
        $height = 630;
        $img = imagecreatetruecolor($width, $height);
        assert($img !== false);

        $bg = imagecolorallocate($img, 15, 23, 42);
        $card = imagecolorallocate($img, 30, 41, 59);
        $indigo = imagecolorallocate($img, 79, 70, 229);
        $white = imagecolorallocate($img, 248, 250, 252);
        $muted = imagecolorallocate($img, 148, 163, 184);
        $emerald = imagecolorallocate($img, 16, 185, 129);

        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        imagefilledrectangle($img, 48, 48, $width - 48, $height - 48, $card);
        imagefilledrectangle($img, 48, 48, $width - 48, 60, $indigo);

        imagestring($img, 5, 90, 100, 'OPENSOURCE PULSE  |  GITHUB HEALTH REPORT', $muted);
        imagestring($img, 5, 90, 170, substr($repository->full_name, 0, 60), $white);
        imagestring($img, 4, 90, 225, substr((string) ($repository->description ?? 'Transparent repository health analytics'), 0, 95), $muted);

        $score = $repository->currentHealthScore;
        $scoreText = $score?->overall_score !== null
            ? sprintf('Health Score: %.1f / 100 (%s)', $score->overall_score, $score->bandLabel())
            : 'Status: '.($score?->bandLabel() ?? 'Pending Sync');

        imagestring($img, 5, 90, 320, $scoreText, $emerald);
        imagestring($img, 4, 90, 390, sprintf('Stars: %s   Forks: %s   Language: %s', number_format($repository->stars_count), number_format($repository->forks_count), $repository->language ?? 'N/A'), $white);
        imagestring($img, 3, 90, 510, 'Last synced: '.($repository->last_synced_at?->toDateTimeString() ?? 'Pending').' UTC', $muted);

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return $png;
    }

    private function buildFlatBadgeSvg(string $label, string $value, string $hexColor): string
    {
        $leftW = max(68, strlen($label) * 7 + 16);
        $rightW = max(58, strlen($value) * 7 + 16);
        $totalW = $leftW + $rightW;
        $leftX = (int) round($leftW / 2);
        $rightX = $leftW + (int) round($rightW / 2);

        $safeLabel = htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $safeValue = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $rawSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$totalW}" height="20" role="img" aria-label="{$safeLabel}: {$safeValue}">
  <title>{$safeLabel}: {$safeValue}</title>
  <rect width="{$leftW}" height="20" rx="3" fill="#1e293b"/>
  <rect x="{$leftW}" width="{$rightW}" height="20" rx="3" fill="{$hexColor}"/>
  <rect x="{$leftW}" width="4" height="20" fill="{$hexColor}"/>
  <g fill="#fff" text-anchor="middle" font-family="DejaVu Sans,Verdana,Geneva,sans-serif" font-size="11">
    <text x="{$leftX}" y="14">{$safeLabel}</text>
    <text x="{$rightX}" y="14" font-weight="bold">{$safeValue}</text>
  </g>
</svg>
SVG;

        $sanitizer = new SvgSanitizer;

        return (string) ($sanitizer->sanitize($rawSvg) ?: $rawSvg);
    }
}
