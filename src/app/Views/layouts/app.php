<?php use App\Models\ResourceModel; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle) ?> | GIC</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.min.css'), 'attr') ?>">
</head>
<body class="bg-body-tertiary">
    <div class="d-flex min-vh-100">
        <aside class="d-flex flex-column flex-shrink-0 position-sticky top-0 vh-100 bg-dark text-white p-2 p-md-3"
            style="width: 13rem; max-width: 40vw">
            <a class="text-white fw-bold fs-4 text-decoration-none px-2 mb-4" href="<?= esc(site_url(), 'attr') ?>">GIC</a>
            <nav class="nav nav-pills flex-column gap-1" aria-label="Main menu">
                <a href="<?= esc(site_url(), 'attr') ?>"
                    class="nav-link text-white<?= $activePage === 'home' ? ' active' : '' ?>"
                    <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
                <?php if (can_access(ResourceModel::USER_VIEW)): ?>
                    <a href="<?= esc(site_url('users'), 'attr') ?>"
                        class="nav-link text-white<?= $activePage === 'users' ? ' active' : '' ?>"
                        <?= $activePage === 'users' ? 'aria-current="page"' : '' ?>>Users</a>
                <?php elseif (can_access(ResourceModel::USER_ADD)): ?>
                    <a href="<?= esc(site_url('users/new'), 'attr') ?>" class="nav-link text-white">Create user</a>
                <?php endif; ?>
                <?php if (can_access(ResourceModel::ROLE_VIEW)): ?>
                    <a href="<?= esc(site_url('roles'), 'attr') ?>"
                        class="nav-link text-white<?= $activePage === 'roles' ? ' active' : '' ?>"
                        <?= $activePage === 'roles' ? 'aria-current="page"' : '' ?>>Roles</a>
                <?php elseif (can_access(ResourceModel::ROLE_ADD)): ?>
                    <a href="<?= esc(site_url('roles/new'), 'attr') ?>" class="nav-link text-white">Create role</a>
                <?php endif; ?>
            </nav>
            <form class="mt-auto pt-3" action="<?= esc(site_url('logout'), 'attr') ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-light w-100" type="submit">Log out</button>
            </form>
        </aside>
        <main class="flex-grow-1 p-3 p-md-4" style="min-width: 0">
            <?= $this->renderSection('content') ?>
        </main>
    </div>
    <script src="<?= esc(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js'), 'attr') ?>"></script>
</body>
</html>
