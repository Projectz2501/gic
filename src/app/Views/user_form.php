<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm" style="max-width: 36rem">
    <div class="card-body p-3 p-md-4">
        <h1 class="h2 mb-4"><?= esc($pageTitle) ?></h1>
        <?php if ($errors !== []): ?>
            <div class="alert alert-warning" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form action="<?= esc(site_url($formPath), 'attr') ?>" method="post">
            <?= csrf_field() ?>
            <?php foreach (['name' => 'Full name', 'username' => 'Username', 'email' => 'Email'] as $field => $label): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= esc($field, 'attr') ?>"><?= esc($label) ?></label>
                    <input type="<?= $field === 'email' ? 'email' : 'text' ?>"
                        class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>"
                        id="<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>"
                        value="<?= esc($account[$field] ?? '', 'attr') ?>" maxlength="100"
                        <?= $field === 'username' && $userId !== null ? '' : 'required' ?>>
                </div>
            <?php endforeach; ?>
            <div class="mb-3">
                <label class="form-label" for="password"><?= $userId === null ? 'Password' : 'New password' ?></label>
                <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                    type="password" id="password" name="password" autocomplete="new-password"
                    aria-describedby="password-requirements" <?= $userId === null ? 'required' : '' ?>>
                <div id="password-requirements" class="form-text">
                    <?= esc($passwordRequirements) ?>
                    <?php if ($userId !== null): ?>
                        Leave both password fields blank to keep the current password.
                    <?php endif; ?>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password-confirmation">Confirm password</label>
                <input class="form-control<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                    type="password" id="password-confirmation" name="password_confirmation"
                    autocomplete="new-password" <?= $userId === null ? 'required' : '' ?>>
            </div>
            <button type="submit" class="btn btn-primary"><?= $userId === null ? 'Create user' : 'Save changes' ?></button>
            <a class="btn btn-outline-secondary"
                href="<?= esc(can_access(\App\Models\ResourceModel::USER_VIEW) ? site_url('users') : site_url(), 'attr') ?>">Cancel</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
