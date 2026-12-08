<?php if ($pagination['totalItems'] > 0): ?>
    <?php
    $precedentPage = $pagination['queryParams'];
    $precedentPage[$pagination['perPageParam']] = $pagination['perPage'];
    $precedentPage[$pagination['pageParam']] = $pagination['currentPage'] - 1;
    $suivantPage = $pagination['queryParams'];
    $suivantPage[$pagination['perPageParam']] = $pagination['perPage'];
    $suivantPage[$pagination['pageParam']] = $pagination['currentPage'] + 1;
    ?>
    <nav class="pagination" aria-label="Pagination">
        <div class="pagination-pages">
            <?php if ($pagination['currentPage'] > 1): ?>
                <a class="btn ghost small" href="?<?= escapeView(http_build_query($precedentPage)) ?>">← Précédent</a>
            <?php endif; ?>
            <span>Page <?= (int) $pagination['currentPage'] ?> sur <?= (int) $pagination['totalPages'] ?>
                <span class="muted">(<?= (int) $pagination['totalItems'] ?> résultats)</span>
            </span>
            <?php if ($pagination['currentPage'] < $pagination['totalPages']): ?>
                <a class="btn ghost small" href="?<?= escapeView(http_build_query($suivantPage)) ?>">Suivant →</a>
            <?php endif; ?>
        </div>
        <form method="get" action="?" class="pagination-size">
            <?php foreach ($pagination['queryParams'] as $nomParametre => $valeurParametre): ?>
                <input type="hidden" name="<?= escapeView($nomParametre) ?>" value="<?= escapeView((string) $valeurParametre) ?>">
            <?php endforeach; ?>
            <input type="hidden" name="<?= escapeView($pagination['pageParam']) ?>" value="1">
            <label for="<?= escapeView($pagination['perPageParam']) ?>">Éléments par page</label>
            <input id="<?= escapeView($pagination['perPageParam']) ?>"
                   type="number"
                   name="<?= escapeView($pagination['perPageParam']) ?>"
                   min="1"
                   max="100"
                   step="1"
                   required
                   value="<?= (int) $pagination['perPage'] ?>">
            <button class="btn ghost small" type="submit">Appliquer</button>
        </form>
    </nav>
<?php endif; ?>
