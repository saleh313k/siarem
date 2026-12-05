<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Activity;
use App\Models\FollowUp;
use App\Models\Lead;
use Core\Database;

/**
 * Follow-up business rules. Keeps `leads.next_follow_up_at` consistent:
 * it always equals the earliest PENDING follow-up of the lead (or NULL).
 */
final class FollowUpService
{
    private FollowUp $followUps;
    private Lead $leads;
    private Activity $activities;
    private Database $db;
    private JalaliDateService $dates;

    public function __construct()
    {
        $this->followUps  = new FollowUp();
        $this->leads      = new Lead();
        $this->activities = new Activity();
        $this->db         = Database::getInstance();
        $this->dates      = JalaliDateService::instance();
    }

    public function overdueCountFor(array $user): int
    {
        return $this->followUps->overdueCount($user['role'] === 'sales' ? (int)$user['id'] : null, $this->dates->nowString());
    }

    /** Sales users may only touch follow-ups assigned to them. */
    public function canAccess(array $followUp, array $user): bool
    {
        return $user['role'] !== 'sales' || (int)$followUp['assigned_to'] === (int)$user['id'];
    }

    /** Recompute leads.next_follow_up_at from the pending follow-ups. */
    public function syncLead(int $leadId): void
    {
        $this->leads->update($leadId, ['next_follow_up_at' => $this->followUps->minPendingTime($leadId)]);
    }

    /**
     * @param array{lead_id:int,follow_up_at:string,description:?string,assigned_to:?int} $data  follow_up_at is Gregorian
     */
    public function create(array $data, array $actor): int
    {
        return (int)$this->db->transaction(function () use ($data, $actor) {
            $lead = $this->leads->find((int)$data['lead_id']);
            if ($lead === null) {
                throw new BusinessException('سرنخ مورد نظر پیدا نشد.');
            }
            if ($lead['status'] !== 'active') {
                throw new BusinessException('برای سرنخ بسته‌شده (برنده یا از دست رفته) نمی‌توان پیگیری ثبت کرد.', 'lead_id');
            }
            $this->assertNotPast($data['follow_up_at']);
            $this->assertAssignable($data['assigned_to'] ?? null);

            $assigned = $actor['role'] === 'sales'
                ? (int)$actor['id']
                : ((int)($data['assigned_to'] ?? 0) ?: (int)($lead['assigned_to'] ?? 0) ?: (int)$actor['id']);

            $id = $this->followUps->create([
                'lead_id' => (int)$lead['id'], 'assigned_to' => $assigned, 'follow_up_at' => $data['follow_up_at'],
                'description' => $data['description'] ?? null, 'status' => 'pending',
            ]);
            $this->activities->add((int)$lead['id'], (int)$actor['id'], 'follow_up',
                'پیگیری برای ' . $this->dates->format($data['follow_up_at'], true) . ' ثبت شد' . $this->suffix($data['description'] ?? null));
            $this->syncLead((int)$lead['id']);
            return $id;
        });
    }

    public function complete(int $id, array $actor, ?string $note = null): void
    {
        $this->db->transaction(function () use ($id, $actor, $note) {
            $f = $this->pendingOrFail($id, $actor);
            $this->followUps->update($id, ['status' => 'completed', 'completed_at' => $this->dates->nowString()]);
            $this->activities->add((int)$f['lead_id'], (int)$actor['id'], 'follow_up',
                'پیگیری ' . $this->dates->format($f['follow_up_at'], true) . ' انجام شد' . $this->suffix($note));
            $this->syncLead((int)$f['lead_id']);
        });
    }

    public function cancel(int $id, array $actor): void
    {
        $this->db->transaction(function () use ($id, $actor) {
            $f = $this->pendingOrFail($id, $actor);
            $this->followUps->update($id, ['status' => 'cancelled']);
            $this->activities->add((int)$f['lead_id'], (int)$actor['id'], 'follow_up',
                'پیگیری ' . $this->dates->format($f['follow_up_at'], true) . ' لغو شد.');
            $this->syncLead((int)$f['lead_id']);
        });
    }

    public function reschedule(int $id, string $newAt, ?string $description, ?int $assignTo, array $actor): void
    {
        $this->db->transaction(function () use ($id, $newAt, $description, $assignTo, $actor) {
            $f = $this->pendingOrFail($id, $actor);
            $this->assertNotPast($newAt);
            $this->assertAssignable($assignTo);
            $data = ['follow_up_at' => $newAt, 'description' => $description];
            if ($assignTo && $actor['role'] !== 'sales') {
                $data['assigned_to'] = $assignTo;
            }
            $this->followUps->update($id, $data);
            $this->activities->add((int)$f['lead_id'], (int)$actor['id'], 'follow_up',
                'زمان پیگیری از ' . $this->dates->format($f['follow_up_at'], true) . ' به ' . $this->dates->format($newAt, true) . ' تغییر کرد.');
            $this->syncLead((int)$f['lead_id']);
        });
    }

    public function delete(int $id, array $actor): void
    {
        $this->db->transaction(function () use ($id, $actor) {
            $f = $this->followUps->findDetailed($id) ?? throw new BusinessException('پیگیری پیدا نشد.');
            AuditService::log('followup.deleted', 'follow_up', $id, ['lead_id' => (int)$f['lead_id']], $actor);
            $this->followUps->delete($id);
            $this->activities->add((int)$f['lead_id'], (int)$actor['id'], 'follow_up',
                'یک پیگیری (' . $this->dates->format($f['follow_up_at'], true) . ') حذف شد.');
            $this->syncLead((int)$f['lead_id']);
        });
    }

    /**
     * Called by LeadService when the "next follow-up" field of the lead form changes.
     *   $newAt === null  -> the earliest pending follow-up is cancelled
     *   existing pending -> it is rescheduled
     *   none pending     -> a new follow-up is created
     */
    public function setLeadNextFollowUp(array $lead, ?string $newAt, array $actor): void
    {
        $leadId   = (int)$lead['id'];
        $earliest = $this->followUps->earliestPending($leadId);

        if ($newAt === null) {
            if ($earliest !== null) {
                $this->followUps->update((int)$earliest['id'], ['status' => 'cancelled']);
                $this->activities->add($leadId, (int)$actor['id'], 'follow_up', 'پیگیری ' . $this->dates->format($earliest['follow_up_at'], true) . ' لغو شد.');
            }
        } elseif ($earliest !== null) {
            if ($earliest['follow_up_at'] !== $newAt) {
                $this->assertNotPast($newAt);
                $this->followUps->update((int)$earliest['id'], ['follow_up_at' => $newAt]);
                $this->activities->add($leadId, (int)$actor['id'], 'follow_up',
                    'زمان پیگیری از ' . $this->dates->format($earliest['follow_up_at'], true) . ' به ' . $this->dates->format($newAt, true) . ' تغییر کرد.');
            }
        } else {
            $this->assertNotPast($newAt);
            $this->followUps->create([
                'lead_id' => $leadId, 'assigned_to' => (int)($lead['assigned_to'] ?: $actor['id']),
                'follow_up_at' => $newAt, 'description' => 'پیگیری برنامه‌ریزی‌شده', 'status' => 'pending',
            ]);
            $this->activities->add($leadId, (int)$actor['id'], 'follow_up', 'پیگیری برای ' . $this->dates->format($newAt, true) . ' ثبت شد.');
        }
        $this->syncLead($leadId);
    }

    // ------------------------------------------------------------------ helpers
    private function pendingOrFail(int $id, array $actor): array
    {
        $f = $this->followUps->findDetailed($id) ?? throw new BusinessException('پیگیری پیدا نشد.');
        if (!$this->canAccess($f, $actor)) {
            \Core\Response::abort(403);
        }
        if ($f['status'] !== 'pending') {
            throw new BusinessException('این پیگیری دیگر در وضعیت «در انتظار» نیست.');
        }
        return $f;
    }

    private function assertAssignable(?int $userId): void
    {
        if ($userId && (new \App\Models\User())->find($userId) === null) {
            throw new BusinessException('کاربر انتخاب‌شده معتبر نیست.', 'assigned_to');
        }
    }

    private function assertNotPast(string $datetime): void
    {
        $limit = $this->dates->now()->modify('-2 minutes')->format('Y-m-d H:i:s');
        if ($datetime < $limit) {
            throw new BusinessException('زمان پیگیری نمی‌تواند در گذشته باشد.', 'follow_up_at');
        }
    }

    private function suffix(?string $text): string
    {
        $text = trim((string)$text);
        return $text === '' ? '.' : ': ' . $text;
    }
}
