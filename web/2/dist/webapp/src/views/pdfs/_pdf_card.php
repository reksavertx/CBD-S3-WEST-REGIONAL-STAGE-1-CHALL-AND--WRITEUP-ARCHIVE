<article class="pdf-card">
    <a href="/pdfs/<?= (int)$pdf['id'] ?>/raw" target="_blank" rel="noreferrer" class="pdf-thumb">
        <span class="pdf-icon">PDF</span>
    </a>
    <div class="pdf-meta">
        <strong><?= e($pdf['title']) ?></strong>
        <span><?= e($pdf['username']) ?> &middot; <?= $pdf['is_public'] ? 'public' : 'private' ?></span>
    </div>
</article>
