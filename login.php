<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h2>Sign in</h2>

<form class="nt-form" method="post" action="<?= site_url('login') ?>">
    <?= csrf_field() ?>
    <label for="email">Email:</label>
    <input id="email" class="form-control" type="email" name="email" value="<?= esc(old('email')) ?>" required>

    <label for="password">Password:</label>
    <input id="password" class="form-control" type="password" name="password" required>

    <button type="submit" class="btn btn-dark">Sign in</button>
</form>

<p>New user? <a href="<?= site_url('register') ?>">Sign up</a></p>
<?= $this->endSection() ?>
