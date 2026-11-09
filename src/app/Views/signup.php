<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign up | GIC</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.min.css'), 'attr') ?>">
</head>
<body class="bg-body-tertiary">
    <main class="container py-5">
        <div class="card border-0 shadow-sm mx-auto" style="max-width: 32rem">
            <div class="card-body p-4">
                <span class="badge text-bg-primary mb-3">GIC</span>
                <h1 class="h2 mb-4">Create an account</h1>
                <?php if ($errors !== []): ?>
                    <div class="alert alert-warning" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= esc($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form action="<?= esc(site_url('signup'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <?php foreach (['name' => 'Full name', 'username' => 'Username', 'email' => 'Email'] as $field => $label): ?>
                        <div class="mb-3">
                            <label for="<?= esc($field, 'attr') ?>" class="form-label"><?= esc($label) ?></label>
                            <input type="<?= $field === 'email' ? 'email' : 'text' ?>"
                                class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>"
                                id="<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>"
                                value="<?= esc($account[$field] ?? '', 'attr') ?>"
                                maxlength="100" autocomplete="<?= esc($field, 'attr') ?>" required>
                        </div>
                    <?php endforeach; ?>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                            id="password" name="password" autocomplete="new-password"
                            aria-describedby="password-requirements" required>
                        <div class="form-text" id="password-requirements"><?= esc($passwordRequirements) ?></div>
                    </div>
                    <div class="mb-4">
                        <label for="password-confirmation" class="form-label">Confirm password</label>
                        <input type="password"
                            class="form-control<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                            id="password-confirmation" name="password_confirmation" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Sign up</button>
                </form>
                <p class="mt-3 mb-0 text-center"><a href="<?= esc(site_url('login'), 'attr') ?>">Back to sign in</a></p>
            </div>
        </div>
    </main>
</body>
</html>
