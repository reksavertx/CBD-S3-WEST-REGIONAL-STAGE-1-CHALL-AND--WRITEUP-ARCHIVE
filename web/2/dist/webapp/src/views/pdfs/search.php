<section class="panel">
    <h1>Search</h1>
    <form method="get" class="search-bar">
        <input id="search" name="q" value="<?= e($query ?? '') ?>" placeholder="Search title or filename" required>
        <button type="submit">Search</button>
    </form>
</section>

<?php if (isset($query) && $query !== ''): ?>
    <section>
        <h2>Results for "<?= e($query) ?>"</h2>
        <?php if ($matches): ?>
            <?php foreach ($matches as $pdf): ?>
                <div class="single-result">
                    <div class="pdf-preview">
                        <iframe src="/pdfs/<?= (int)$pdf['id'] ?>/raw" title="<?= e($pdf['title']) ?>"></iframe>
                    </div>
                    <div>
                        <h3><?= e($pdf['title']) ?></h3>
                        <p><?= e($pdf['original_filename']) ?></p>
                        <p><?= e($pdf['username']) ?> &middot; <?= $pdf['is_public'] ? 'public' : 'private' ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty">No visible PDF matched that search.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
