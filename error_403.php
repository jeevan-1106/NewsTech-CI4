<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>403 Forbidden</title>
</head>
<body>
    <h1>403 Forbidden</h1>
    <p><?= esc($message ?? 'You do not have permission to access this resource.') ?></p>
    <p><a href="<?= site_url('/') ?>">Back to Home</a></p>
</body>
</html>
