<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\FollowUp;
use App\Models\Lead;

/** Collects every number shown on the dashboard from MySQL (nothing is hard-coded). */
final class DashboardService
{
    private Lead $leads;
    private FollowUp $followUps;
    private JalaliDateService $dates;

    public function __construct()
    {
        $this->leads = new Lead();
        $this->followUps = new FollowUp();
        $this->dates = JalaliDateService::instance();
    }

    public function build(array $user): array
    {
        $scope = $user['role'] === 'sales' ? (int)$user['id'] : null;
        $now = $this->dates->nowString();
        $todayEnd = $this->dates->endOfTodayString();

        $stages = $this->leads->countByStage($scope);
        $byKey = [];
        foreach ($stages as $s) {
            $byKey[$s['stage_key']] = $s;
        }
        $totals = $this->leads->totalsByStatus($scope);
        $fu = $this->followUps->counts($scope, $now, $todayEnd);

        $cards = [
            'total'     => array_sum(array_column($stages, 'total')),
            'new'       => $byKey['NEW_LEAD']['total'] ?? 0,
            'contacted' => $byKey['CONTACTED']['total'] ?? 0,
            'qualified' => $byKey['QUALIFIED']['total'] ?? 0,
            'proposal'  => $byKey['PROPOSAL_SENT']['total'] ?? 0,
            'won'       => $totals['won']['count'],
            'lost'      => $totals['lost']['count'],
            'overdue'   => $fu['overdue'],
            'today'     => $fu['today'],
        ];

        $bySource = $this->leads->countBySource($scope);
        $sourceLabels = labels('lead_sources');

        return [
            'cards' => $cards,
            'stageIds' => array_column($stages, 'id', 'stage_key'),
            'values' => ['won' => $totals['won']['value'], 'pipeline' => $totals['active']['value'], 'lost' => $totals['lost']['value']],
            'charts' => [
                'stages' => [
                    'labels' => array_column($stages, 'title_fa'),
                    'values' => array_column($stages, 'total'),
                ],
                'sources' => [
                    'labels' => array_map(static fn($r) => $sourceLabels[$r['lead_source']] ?? $r['lead_source'], $bySource),
                    'values' => array_map(static fn($r) => (int)$r['c'], $bySource),
                ],
                'monthly' => $this->monthly($scope),
                'wonLost' => ['labels' => ['برنده', 'از دست رفته'], 'values' => [$totals['won']['count'], $totals['lost']['count']]],
            ],
            'recent' => $this->leads->recent($scope, 8),
            'upcoming' => $this->followUps->upcoming($scope, 8),
            'now' => $now,
        ];
    }

    /** Leads created per Jalali month for the last 12 months (oldest first). */
    private function monthly(?int $scope): array
    {
        [$jy, $jm] = $this->dates->currentJalaliMonth();
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $y = $jy;
            $m = $jm - $i;
            while ($m < 1) {
                $m += 12;
                $y--;
            }
            $months[] = [$y, $m];
        }
        $since = $this->dates->monthRange(...$months[0])[0];
        $daily = $this->leads->dailyCreated($since, $scope);

        $counts = array_fill_keys(array_map(static fn($ym) => $ym[0] . '-' . $ym[1], $months), 0);
        foreach ($daily as $day => $c) {
            [$gy, $gm, $gd] = array_map('intval', explode('-', (string)$day));
            [$y, $m] = $this->dates->gregorianToJalali($gy, $gm, $gd);
            if (isset($counts["$y-$m"])) {
                $counts["$y-$m"] += (int)$c;
            }
        }
        return [
            'labels' => array_map(fn($ym) => $this->dates->monthName($ym[1]) . ' ' . $this->dates->persianDigits(substr((string)$ym[0], 2)), $months),
            'values' => array_values($counts),
        ];
    }
}
