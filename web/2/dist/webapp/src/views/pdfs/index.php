<section class="hero">
    <div>
        <h1>Upload and find PDFs</h1>
        <p>Search returns visible matches. Single results are embedded directly on the page.</p>
    </div>
    <form action="/search" method="get" class="search-bar">
        <input name="q" placeholder="Search title or filename" required>
        <button type="submit">Search</button>
    </form>
</section>

<?php if (is_logged_in()): ?>
    <section>
        <div class="section-head">
            <h2>Your uploads</h2>
            <a class="button-link" href="/upload">Upload</a>
        </div>
        <?php if ($own_pdfs): ?>
            <div class="grid">
                <?php foreach ($own_pdfs as $pdf): ?>
                    <?php require __DIR__ . '/_pdf_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">No uploads yet.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section>
    <div class="section-head">
        <h2>Recent public PDFs</h2>
    </div>
    <?php if ($recent_public): ?>
        <div class="grid">
            <?php foreach ($recent_public as $pdf): ?>
                <?php require __DIR__ . '/_pdf_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty">No public uploads yet.</p>
    <?php endif; ?>
</section>
