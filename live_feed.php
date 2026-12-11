<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div id="nt-live-app">
    <h2>Live AJAX Feed (<code>/api/v1</code>)</h2>

    <p id="api-category-tabs">
        Filter:
        <button type="button" data-category="">All</button>
        <?php foreach ($categories as $c): ?>
            <button type="button" data-category="<?= esc($c['slug']) ?>"><?= esc($c['name']) ?></button>
        <?php endforeach; ?>
    </p>

    <p>
        Live Search: <input id="api-live-search" type="text" placeholder="Type keyword...">
        <button id="api-search-clear" type="button">Clear</button>
    </p>

    <p id="api-loading" class="nt-hidden"><b>Loading...</b></p>
    <p id="api-error" class="nt-error nt-hidden"></p>
    <p id="api-empty" class="nt-hidden">No stories found.</p>

    <div id="api-feed-grid"></div>

    <p><button id="api-load-more" class="nt-hidden" type="button">Load more</button></p>

    <hr>
    <h3>API Token Test (Bearer Auth)</h3>
    <form id="api-login-form">
        Email:<br>
        <input id="api-email" type="email" required><br><br>
        Password:<br>
        <input id="api-password" type="password" required><br><br>
        <button type="submit">Get Token</button>
        <button type="button" id="api-logout-btn" class="nt-hidden">Revoke Token</button>
    </form>
    <p id="api-auth-status">Not authenticated.</p>

    <h4>Create Article via API (<code>POST /api/v1/articles</code>)</h4>
    <form id="api-create-form">
        Title:<br>
        <input id="api-art-title" type="text" size="50"><br><br>
        Category:<br>
        <select id="api-art-category">
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= esc($c['name']) ?></option>
            <?php endforeach; ?>
        </select><br><br>
        Summary:<br>
        <textarea id="api-art-summary" rows="2" cols="50"></textarea><br><br>
        Body:<br>
        <textarea id="api-art-body" rows="4" cols="50"></textarea><br><br>
        <button type="submit">Publish via API</button>
    </form>
    <p id="api-create-feedback"></p>
</div>
<?= $this->endSection() ?>
