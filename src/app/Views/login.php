<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | GIC</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.min.css'), 'attr') ?>">
</head>
<body class="bg-body-tertiary">
    <main class="container py-5">
        <div class="card border-0 shadow-sm mx-auto" style="max-width: 28rem">
            <div class="card-body p-4">
                <span class="badge text-bg-primary mb-3">GIC</span>
                <h1 class="h2 mb-4">Sign in</h1>
                <?php if ($warning !== null): ?>
                    <div class="alert alert-warning" role="alert"><?= esc($warning) ?></div>
                <?php endif; ?>
                <?php if ($notice !== null): ?>
                    <div class="alert alert-success" role="status"><?= esc($notice) ?></div>
                <?php endif; ?>
                <form action="<?= esc(site_url('login'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="identifier" class="form-label">Email or username</label>
                        <input type="text" class="form-control" id="identifier" name="identifier"
                            value="<?= esc($identifier, 'attr') ?>" maxlength="100" autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                            autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Sign in</button>
                </form>
                <p class="mt-3 mb-0 text-center"><a href="<?= esc(site_url('signup'), 'attr') ?>">Create an account</a></p>
            </div>
        </div>
    </main>
</body>
</html>
