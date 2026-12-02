<?php
/**
 * Pagination bar. Keeps the current filters in the links.
 *
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $path    e.g. '/logs'
 * @var array  $query   current filters
 */

$pageCount = max(1, (int) ceil($total / $perPage));
$firstRow = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
$lastRow = min($total, $page * $perPage);

// Show the first page, the last page and two pages around the current one.
$visiblePages = array_unique(array_filter(
    [1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pageCount],
    fn ($number) => $number >= 1 && $number <= $pageCount
));
sort($visiblePages);
?>
<nav class="pagination" aria-label="Pagination">
    <span><?= $firstRow ?>–<?= $lastRow ?> sur <?= $total ?></span>
    <?php if ($pageCount > 1): ?>
        <div class="pagination__links">
            <?php if ($page > 1): ?>
                <a href="<?= e(url($path, $query + ['page' => $page - 1])) ?>" aria-label="Page précédente">‹</a>
            <?php endif; ?>
            <?php $previous = 0; foreach ($visiblePages as $number): ?>
                <?php if ($number - $previous > 1): ?><span class="muted" aria-hidden="true">…</span><?php endif; ?>
                <?php if ($number === $page): ?>
                    <span aria-current="page"><?= $number ?></span>
                <?php else: ?>
                    <a href="<?= e(url($path, $query + ['page' => $number])) ?>"><?= $number ?></a>
                <?php endif; ?>
            <?php $previous = $number; endforeach; ?>
            <?php if ($page < $pageCount): ?>
                <a href="<?= e(url($path, $query + ['page' => $page + 1])) ?>" aria-label="Page suivante">›</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</nav>
