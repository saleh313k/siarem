<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Activity;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\PipelineStage;
use Core\Database;
use Core\Response;

/**
 * Lead business rules: stage/status consistency, activity logging,
 * follow-up synchronisation. Every multi-table change runs in a transaction.
 */
final class LeadService
{
    private Lead $leads;
    private PipelineStage $stages;
    private Activity $activities;
    private FollowUp $followUps;
    private FollowUpService $followUpService;
    private Database $db;
    private JalaliDateService $dates;

    public function __construct()
    {
        $this->leads = new Lead();
        $this->stages = new PipelineStage();
        $this->activities = new Activity();
        $this->followUps = new FollowUp();
        $this->followUpService = new FollowUpService();
        $this->db = Database::getInstance();
        $this->dates = JalaliDateService::instance();
    }

    /** Sales users only access leads assigned to them. */
    public function canAccess(array $lead, array $user): bool
    {
        return $user['role'] !== 'sales' || (int)$lead['assigned_to'] === (int)$user['id'];
    }

    /** Turn raw query-string filters into sanitised DB filters (Jalali dates -> Gregorian). */
    public function filtersFromQuery(array $q): array
    {
        $pick = static fn(string $k, array $allowed): string => in_array($q[$k] ?? '', $allowed, true) ? (string)$q[$k] : '';
        $search = trim((string)($q['q'] ?? ''));
        if ($search !== '' && preg_match('/^[\d۰-۹٠-٩\s+\-]+$/u', $search)) {
            $search = $this->dates->latinDigits($search);
        }
        $assigned = (string)($q['assigned_to'] ?? '');
        return [
            'q'            => mb_substr($search, 0, 100),
            'lead_source'  => $pick('lead_source', array_keys(labels('lead_sources'))),
            'request_type' => $pick('request_type', array_keys(labels('request_types'))),
            'priority'     => $pick('priority', array_keys(labels('priorities'))),
            'status'       => $pick('status', array_keys(labels('lead_statuses'))),
            'stage_id'     => ctype_digit((string)($q['stage_id'] ?? '')) ? (string)$q['stage_id'] : '',
            'assigned_to'  => ($assigned === 'none' || ctype_digit($assigned)) ? $assigned : '',
            'follow_from'  => (string)$this->dates->parseJalaliInput($q['follow_from'] ?? null, false),
            'follow_to'    => (string)$this->dates->parseJalaliInput($q['follow_to'] ?? null, false),
            'follow_quick' => $pick('follow_quick', ['overdue', 'today', 'none']),
            'now'          => $this->dates->nowString(),
            'today_end'    => $this->dates->endOfTodayString(),
        ];
    }

    // ------------------------------------------------------------------ create
    public function create(array $d, array $user): int
    {
        return (int)$this->db->transaction(function () use ($d, $user) {
            $stage = $this->stages->find((int)$d['pipeline_stage_id']) ?? throw new BusinessException('مرحله انتخاب‌شده معتبر نیست.', 'pipeline_stage_id');
            $state = $this->resolveState($stage, $d['outcome'] ?? null, $d['loss_reason'] ?? null, null);
            $assigned = $user['role'] === 'sales' ? (int)$user['id'] : ($d['assigned_to'] ?: null);
            $this->assertAssignable($assigned);
            $next = $d['next_follow_up_at'] ?? null;
            if ($next !== null && $state['status'] === 'active') {
                $this->assertNotPast($next);
            }

            $id = $this->leads->create([
                'customer_name' => $d['customer_name'], 'phone' => $d['phone'], 'email' => $d['email'] ?? null,
                'company_name' => $d['company_name'] ?? null, 'lead_source' => $d['lead_source'],
                'request_type' => $d['request_type'], 'description' => $d['description'] ?? null,
                'pipeline_stage_id' => (int)$stage['id'], 'assigned_to' => $assigned,
                'next_follow_up_at' => null, 'estimated_value' => $d['estimated_value'] ?? 0,
                'priority' => $d['priority'] ?? 'medium',
            ] + $state);

            $this->activities->add($id, (int)$user['id'], 'note', 'سرنخ جدید در سیستم ثبت شد.');
            AuditService::log('lead.created', 'lead', $id, ['customer' => $d['customer_name']], $user);
            if ($state['status'] !== 'active') {
                $this->activities->add($id, (int)$user['id'], 'status_change', $this->closeText($stage, $state));
            } elseif ($next !== null) {
                $this->followUpService->setLeadNextFollowUp($this->leads->find($id), $next, $user);
            }
            return $id;
        });
    }

    // ------------------------------------------------------------------ update
    public function update(int $id, array $d, array $user): void
    {
        $this->db->transaction(function () use ($id, $d, $user) {
            $old = $this->leads->findDetailed($id) ?? Response::abort(404);
            if (!$this->canAccess($old, $user)) {
                Response::abort(403);
            }
            $stage = $this->stages->find((int)$d['pipeline_stage_id']) ?? throw new BusinessException('مرحله انتخاب‌شده معتبر نیست.', 'pipeline_stage_id');

            // keep the previous outcome when the lead stays closed and no new one was posted
            $outcome = $d['outcome'] ?? null;
            if ($outcome === null && (int)$stage['id'] === (int)$old['pipeline_stage_id'] && $old['status'] !== 'active') {
                $outcome = $old['status'];
            }
            $state = $this->resolveState($stage, $outcome, $d['loss_reason'] ?? null, $old);

            $assigned = (int)($old['assigned_to'] ?? 0) ?: null;
            if (\Core\Auth::can('leads.assign')) {
                $assigned = $d['assigned_to'] ?: null;
                $this->assertAssignable($assigned);
            }

            $fields = [
                'customer_name' => $d['customer_name'], 'phone' => $d['phone'], 'email' => $d['email'] ?? null,
                'company_name' => $d['company_name'] ?? null, 'lead_source' => $d['lead_source'],
                'request_type' => $d['request_type'], 'description' => $d['description'] ?? null,
                'estimated_value' => $d['estimated_value'] ?? 0, 'priority' => $d['priority'] ?? 'medium',
            ];
            $infoChanged = false;
            foreach ($fields as $k => $v) {
                if ((string)$v !== (string)($old[$k] ?? '') && !($k === 'estimated_value' && (float)$v === (float)$old[$k])) {
                    $infoChanged = true;
                }
            }

            $this->leads->update($id, $fields + ['pipeline_stage_id' => (int)$stage['id'], 'assigned_to' => $assigned] + $state);
            $actor = (int)$user['id'];
            AuditService::log('lead.updated', 'lead', $id, ['customer' => $d['customer_name']], $user);

            if ((int)$old['pipeline_stage_id'] !== (int)$stage['id'] || $old['status'] !== $state['status']) {
                $this->activities->add($id, $actor, 'status_change', $this->transitionText($old, $stage, $state));
            }
            if ((int)($old['assigned_to'] ?? 0) !== (int)($assigned ?? 0)) {
                $names = (new \App\Models\User())->assignable();
                $this->activities->add($id, $actor, 'note', 'مسئول پیگیری از «' . ($old['assignee_name'] ?? 'بدون مسئول') . '» به «' . ($names[$assigned] ?? 'بدون مسئول') . '» تغییر کرد.');
                $this->followUps->reassignPending($id, $old['assigned_to'] ? (int)$old['assigned_to'] : null, $assigned);
            }
            if ($infoChanged) {
                $this->activities->add($id, $actor, 'note', 'اطلاعات سرنخ ویرایش شد.');
            }

            // follow-up consistency
            $fresh = $this->leads->find($id);
            if ($state['status'] !== 'active') {
                $n = $this->followUps->cancelPending($id);
                if ($n > 0) {
                    $this->activities->add($id, $actor, 'follow_up', "با بسته شدن سرنخ، {$n} پیگیری در انتظار لغو شد.");
                }
                $this->followUpService->syncLead($id);
            } else {
                $next = $d['next_follow_up_at'] ?? null;
                if ($next !== ($old['next_follow_up_at'] ?? null)) {
                    $this->followUpService->setLeadNextFollowUp($fresh, $next, $user);
                } else {
                    $this->followUpService->syncLead($id);
                }
            }
        });
    }

    // ------------------------------------------------------------------ delete
    public function delete(int $id, array $user): void
    {
        if (!\Core\Auth::can('leads.delete')) {
            Response::abort(403);
        }
        $lead = $this->leads->find($id) ?? Response::abort(404);
        AuditService::log('lead.deleted', 'lead', (int)$lead['id'], ['customer' => $lead['customer_name'], 'phone' => $lead['phone']], $user);
        $this->leads->delete((int)$lead['id']); // follow_ups + activities removed by ON DELETE CASCADE
    }

    // -------------------------------------------------------------- stage move
    /** Used by the pipeline board (drag & drop) and the lead page. */
    public function moveStage(int $leadId, int $stageId, ?string $outcome, ?string $lossReason, array $user): array
    {
        return $this->db->transaction(function () use ($leadId, $stageId, $outcome, $lossReason, $user) {
            $old = $this->leads->findDetailed($leadId) ?? Response::abort(404);
            if (!$this->canAccess($old, $user)) {
                Response::abort(403);
            }
            $stage = $this->stages->find($stageId) ?? throw new BusinessException('مرحله انتخاب‌شده معتبر نیست.', 'stage_id');

            if ($outcome === null && (int)$stage['id'] === (int)$old['pipeline_stage_id'] && $old['status'] !== 'active') {
                $outcome = $old['status'];
            }
            $state = $this->resolveState($stage, $outcome, $lossReason, $old);

            $same = (int)$old['pipeline_stage_id'] === $stageId && $old['status'] === $state['status']
                && ($state['status'] !== 'lost' || (string)$state['lost_reason'] === (string)$old['lost_reason']);
            if ($same) {
                return ['changed' => false, 'lead' => $old];
            }

            $this->leads->update($leadId, ['pipeline_stage_id' => $stageId] + $state);
            $this->activities->add($leadId, (int)$user['id'], 'status_change', $this->transitionText($old, $stage, $state));
            AuditService::log('lead.stage_changed', 'lead', $leadId, ['from' => $old['stage_key'], 'to' => $stage['stage_key'], 'status' => $state['status']], $user);

            if ($state['status'] !== 'active') {
                $n = $this->followUps->cancelPending($leadId);
                if ($n > 0) {
                    $this->activities->add($leadId, (int)$user['id'], 'follow_up', "با بسته شدن سرنخ، {$n} پیگیری در انتظار لغو شد.");
                }
            }
            $this->followUpService->syncLead($leadId);
            return ['changed' => true, 'lead' => $this->leads->findDetailed($leadId)];
        });
    }

    // -------------------------------------------------------------- activities
    public function addActivity(int $leadId, string $type, string $description, array $user): void
    {
        $lead = $this->leads->find($leadId) ?? Response::abort(404);
        if (!$this->canAccess($lead, $user)) {
            Response::abort(403);
        }
        if (!in_array($type, ['note', 'call', 'email', 'meeting'], true)) {
            throw new BusinessException('نوع فعالیت نامعتبر است.', 'activity_type');
        }
        $this->activities->add($leadId, (int)$user['id'], $type, $description);
    }

    // ----------------------------------------------------------------- helpers
    /**
     * Stage <-> status rule:  final stage => won|lost (+ optional loss reason), otherwise => active.
     * @return array{status:string,lost_reason:?string,closed_at:?string}
     */
    private function resolveState(array $stage, ?string $outcome, ?string $lossReason, ?array $old): array
    {
        if ((int)$stage['is_final'] !== 1) {
            return ['status' => 'active', 'lost_reason' => null, 'closed_at' => null];
        }
        if (!in_array($outcome, ['won', 'lost'], true)) {
            throw new BusinessException('برای انتقال به مرحله نهایی باید نتیجه را مشخص کنید: برنده یا از دست رفته.', 'outcome', 'requires_outcome');
        }
        $reason = trim((string)$lossReason);
        $closedAt = ($old !== null && $old['status'] === $outcome && !empty($old['closed_at'])) ? $old['closed_at'] : $this->dates->nowString();
        return [
            'status' => $outcome,
            'lost_reason' => $outcome === 'lost' && $reason !== '' ? mb_substr($reason, 0, 255) : null,
            'closed_at' => $closedAt,
        ];
    }

    private function transitionText(array $old, array $stage, array $state): string
    {
        $text = 'مرحله از «' . $old['stage_title'] . '» به «' . $stage['title_fa'] . '» تغییر کرد';
        if ($state['status'] !== 'active') {
            $text .= '؛ نتیجه: ' . label('lead_statuses', $state['status']);
            if ($state['lost_reason']) {
                $text .= ' (' . $state['lost_reason'] . ')';
            }
        } elseif ($old['status'] !== 'active') {
            $text .= '؛ سرنخ دوباره فعال شد';
        }
        return $text . '.';
    }

    private function closeText(array $stage, array $state): string
    {
        return 'سرنخ در مرحله «' . $stage['title_fa'] . '» با نتیجه «' . label('lead_statuses', $state['status']) . '» ثبت شد.';
    }

    /** مسئول پیگیری باید کاربری از همین مستأجر باشد (User::find با tenant_id محدود است). */
    private function assertAssignable(?int $userId): void
    {
        if ($userId !== null && (new \App\Models\User())->find((int)$userId) === null) {
            throw new BusinessException('کاربر انتخاب‌شده معتبر نیست.', 'assigned_to');
        }
    }

    private function assertNotPast(string $datetime): void
    {
        if ($datetime < $this->dates->now()->modify('-2 minutes')->format('Y-m-d H:i:s')) {
            throw new BusinessException('زمان پیگیری نمی‌تواند در گذشته باشد.', 'next_follow_up_at');
        }
    }
}
