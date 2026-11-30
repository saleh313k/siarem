<?php /** expects $l (lead row with stage_title, status, is_final) */
if (($l['status'] ?? 'active') === 'won'): ?><span class="badge rounded-pill text-bg-success"><i class="bi bi-trophy ms-1"></i>برنده</span>
<?php elseif (($l['status'] ?? '') === 'lost'): ?><span class="badge rounded-pill text-bg-danger"><i class="bi bi-x-circle ms-1"></i>از دست رفته</span>
<?php else: ?><span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle"><?= e($l['stage_title'] ?? '') ?></span><?php endif; ?>
