<section class="panel">
    <h1>Upload PDF</h1>
    <form method="post" enctype="multipart/form-data" class="form-stack">
        <label>
            Title
            <input name="title" required>
        </label>
        <label>
            PDF file
            <input type="file" name="pdf" accept="application/pdf" required>
        </label>
        <fieldset>
            <legend>Visibility</legend>
            <label class="choice">
                <input type="radio" name="visibility" value="private" checked>
                Private
            </label>
            <label class="choice">
                <input type="radio" name="visibility" value="public">
                Public
            </label>
        </fieldset>
        <button type="submit">Upload</button>
    </form>
</section>
