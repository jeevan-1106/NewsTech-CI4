<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($article['status'] !== 'published'): ?>
    <p class="nt-error">Draft preview (not yet published).</p>
<?php endif; ?>

<p class="nt-category"><?= esc($article['category_name']) ?></p>
<h2><?= esc($article['title']) ?></h2>
<p class="nt-meta">Published: <?= esc($article['published_at'] ?? 'Draft') ?> | By <?= esc($article['author_name'] ?? 'Newsroom') ?></p>

<?php if (!empty($article['image'])): ?>
    <img src="<?= base_url('uploads/' . $article['image']) ?>" class="nt-hero-img" alt="<?= esc($article['title']) ?>">
<?php endif; ?>

<p><b><?= esc($article['summary']) ?></b></p>
<p><?= nl2br(esc($article['body'])) ?></p>
<p><a href="<?= site_url('/') ?>">Back to news</a></p>

<hr>
<h3 id="comments">Comments (<span id="comment-count"><?= count($comments) ?></span>)</h3>
<p id="comment-msg"></p>

<?php if (session()->get('user_id')): ?>
    <form id="comment-form" class="nt-form" method="post" action="<?= site_url('article/' . $article['slug'] . '/comment') ?>">
        <?= csrf_field() ?>
        <label for="comment-body">Add comment as <?= esc(session()->get('user_name')) ?>:</label>
        <textarea id="comment-body" name="body" rows="3" maxlength="1000" class="form-control" required><?= esc(old('body')) ?></textarea>
        <button type="submit" class="btn btn-sm btn-outline-dark">Post comment</button>
    </form>
<?php else: ?>
    <p><a href="<?= site_url('login') ?>">Sign in</a> to post a comment.</p>
<?php endif; ?>

<p id="no-comments" class="<?= empty($comments) ? '' : 'nt-hidden' ?>">No approved comments yet.</p>
<div id="comment-list">
    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <span class="comment-author"><?= esc($c['author_name']) ?></span> (<?= esc($c['created_at']) ?>):<br>
            <?= nl2br(esc($c['body'])) ?>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
