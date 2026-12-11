<?php
$userId   = session()->get('user_id');
$userName = session()->get('user_name');
$userRole = session()->get('user_role');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Tech News') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="nt-body" data-base-url="<?= esc(rtrim(base_url(), '/')) ?>">
<div class="container nt-page">

<header>
    <h1 class="nt-title"><a href="<?= site_url('/') ?>">Tech News</a></h1>
    <nav class="nt-bar">
        <a href="<?= site_url('/') ?>">Home</a> |
        <a href="<?= site_url('live-feed') ?>">AJAX Feed</a>
        <?php if (in_array($userRole, ['reporter', 'editor', 'admin'], true)): ?>
            | <a href="<?= site_url('admin') ?>">Newsroom (<?= esc($userRole) ?>)</a>
        <?php endif; ?>
        |
        <?php if ($userId): ?>
            Signed in as <?= esc($userName) ?> (<?= esc($userRole) ?>) |
            <a href="<?= site_url('logout') ?>">Logout</a>
        <?php else: ?>
            <a href="<?= site_url('login') ?>">Sign in</a> |
            <a href="<?= site_url('register') ?>">Sign up</a>
        <?php endif; ?>
    </nav>
    <form class="nt-search" action="<?= site_url('search') ?>" method="get">
        <label for="q">Search:</label>
        <input type="text" id="q" name="q" class="form-control form-control-sm" value="<?= esc($searchQuery ?? '') ?>">
        <button type="submit" class="btn btn-sm btn-outline-dark">Go</button>
    </form>
    <hr>
</header>

<main>
    <?php foreach (['success' => 'nt-flash', 'info' => 'nt-flash', 'warning' => 'nt-error', 'error' => 'nt-error'] as $key => $class): ?>
        <?php if (session()->getFlashdata($key)): ?>
            <p class="<?= $class ?>"><?= esc(session()->getFlashdata($key)) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <ul class="nt-error">
            <?php foreach ((array)session()->getFlashdata('errors') as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="nt-meta">
    <hr>
    Tech News (CodeIgniter 4 &amp; REST API) | <a href="<?= site_url('/') ?>">Home</a> | <a href="<?= site_url('live-feed') ?>">AJAX Feed</a> | <a href="<?= site_url('api/v1/articles') ?>">API JSON</a>
</footer>

</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
