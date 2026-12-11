<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isEdit = !empty($article);
$role   = session()->get('user_role');
$action = $isEdit ? site_url('admin/articles/edit/' . $article['id']) : site_url('admin/articles/create');
?>
<p><a href="<?= site_url('admin/articles') ?>">Back to admin</a></p>
<hr>

<h2><?= $isEdit ? 'Edit News' : 'Add News' ?></h2>

<form id="article-editor-form" class="nt-form" method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label for="title">Title:</label>
    <input id="title" class="form-control" type="text" name="title" maxlength="220" value="<?= esc(old('title', $article['title'] ?? '')) ?>" required>

    <label for="category_id">Category:</label>
    <select id="category_id" class="form-select" name="category_id" required>
        <?php $selectedCat = old('category_id', $article['category_id'] ?? ''); ?>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)$selectedCat === (string)$c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="status">Status:</label>
    <?php if (in_array($role, ['editor', 'admin'], true)): ?>
        <?php $selectedStatus = old('status', $article['status'] ?? 'draft'); ?>
        <select id="status" class="form-select" name="status">
            <option value="draft" <?= $selectedStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="published" <?= $selectedStatus === 'published' ? 'selected' : '' ?>>Published</option>
        </select>
    <?php else: ?>
        <input id="status" class="form-control" type="text" value="Draft (Editors publish)" disabled>
    <?php endif; ?>

    <label for="summary">Short summary:</label>
    <textarea id="summary" class="form-control" name="summary" rows="2" required><?= esc(old('summary', $article['summary'] ?? '')) ?></textarea>

    <label for="body">Full news details:</label>
    <textarea id="body" class="form-control" name="body" rows="6" required><?= esc(old('body', $article['body'] ?? '')) ?></textarea>

    <label for="image">Image (optional, jpg/png/webp under 2 MB):</label>
    <?php if (!empty($article['image'])): ?>
        <img src="<?= base_url('uploads/' . $article['image']) ?>" class="nt-thumb" alt="Current cover">
    <?php endif; ?>
    <input id="image" class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp">

    <p id="client-form-error" class="nt-error nt-hidden"></p>
    <button type="submit" class="btn btn-dark">Save news</button>
</form>
<?= $this->endSection() ?>
