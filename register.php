<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h2>Create an account</h2>

<form class="nt-form" method="post" action="<?= site_url('register') ?>">
    <?= csrf_field() ?>
    <label for="name">Full name:</label>
    <input id="name" class="form-control" type="text" name="name" value="<?= esc(old('name')) ?>" required>

    <label for="email">Email:</label>
    <input id="email" class="form-control" type="email" name="email" value="<?= esc(old('email')) ?>" required>

    <label for="password">Password (at least 6 characters):</label>
    <input id="password" class="form-control" type="password" name="password" minlength="6" required>

    <label for="password_confirm">Confirm password:</label>
    <input id="password_confirm" class="form-control" type="password" name="password_confirm" minlength="6" required>

    <button type="submit" class="btn btn-dark">Sign up</button>
</form>

<p>Already have an account? <a href="<?= site_url('login') ?>">Sign in</a></p>
<?= $this->endSection() ?>
