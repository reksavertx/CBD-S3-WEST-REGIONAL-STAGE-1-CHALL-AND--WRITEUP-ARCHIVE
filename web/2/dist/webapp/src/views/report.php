<section class="panel auth-panel">
    <h1>Report URL</h1>
    <form method="post" class="form-stack">
        <label>
            URL
            <input type="url" name="url" value="<?= e($url ?? '') ?>" placeholder="http://example.com/path" required>
        </label>
        <button type="submit">Report</button>
    </form>
</section>
