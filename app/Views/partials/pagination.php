<?php /** @var \Core\Paginator $pager */ if ($pager->pages > 1):
    $start = max(1, $pager->page - 2);
    $end   = min($pager->pages, $pager->page + 2); ?>
<nav aria-label="صفحه‌بندی">
    <ul class="pagination pagination-sm mb-0 justify-content-center">
        <li class="page-item <?= $pager->page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(query_url(['page' => $pager->page - 1])) ?>" aria-label="قبلی"><i class="bi bi-chevron-right"></i></a>
        </li>
        <?php if ($start > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= e(query_url(['page' => 1])) ?>"><?= e(fa_num(1)) ?></a></li>
            <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $start; $i <= $end; $i++): ?>
            <li class="page-item <?= $i === $pager->page ? 'active' : '' ?>"><a class="page-link" href="<?= e(query_url(['page' => $i])) ?>"><?= e(fa_num($i)) ?></a></li>
        <?php endfor; ?>
        <?php if ($end < $pager->pages): ?>
            <?php if ($end < $pager->pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= e(query_url(['page' => $pager->pages])) ?>"><?= e(fa_num($pager->pages)) ?></a></li>
        <?php endif; ?>
        <li class="page-item <?= $pager->page >= $pager->pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(query_url(['page' => $pager->page + 1])) ?>" aria-label="بعدی"><i class="bi bi-chevron-left"></i></a>
        </li>
    </ul>
</nav>
<?php endif; ?>
