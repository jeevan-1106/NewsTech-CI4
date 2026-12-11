<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a href="<?= site_url('admin/articles') ?>">Back to admin</a></p>
<hr>

<h2>Manage Categories</h2>

<form class="nt-form" method="post" action="<?= site_url('admin/categories/store') ?>">
    <?= csrf_field() ?>
    <label for="new-category">Category name:</label>
    <input id="new-category" class="form-control" type="text" name="name" maxlength="100" value="<?= esc(old('name')) ?>" required>
    <button type="submit" class="btn btn-sm btn-dark">Add Category</button>
</form>
<br>

<table class="table table-bordered table-sm nt-table">
    <tr><th>Name (edit and save)</th><th>Slug</th><th>Articles</th><th>Delete</th></tr>
    <?php foreach ($categories as $c): ?>
        <tr>
            <td>
                <form method="post" action="<?= site_url('admin/categories/update/' . $c['id']) ?>" class="nt-inline">
                    <?= csrf_field() ?>
                    <input type="text" name="name" class="form-control form-control-sm" maxlength="100" value="<?= esc($c['name']) ?>" required>
                    <button type="submit" class="btn btn-sm btn-outline-dark">Save</button>
                </form>
            </td>
            <td><?= esc($c['slug']) ?></td>
            <td><?= (int)$c['total_articles'] ?></td>
            <td>
                <form method="post" action="<?= site_url('admin/categories/delete/' . $c['id']) ?>" class="nt-inline" data-confirm="Delete this category?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger" <?= (int)$c['total_articles'] > 0 ? 'disabled' : '' ?>>Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?= $this->endSection() ?>
