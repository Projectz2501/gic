<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="gic-sign-in rounded border bg-white p-3" action="<?= esc($formUrl, 'attr') ?>" method="post">
    <?= csrf_field() ?>
    <?php if ($errors !== []) : ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="mb-3">
        <label class="form-label" for="user-username"><?= esc(lang('Gic.username')) ?></label>
        <input id="user-username" name="username" class="form-control<?= isset($errors['username']) ? ' is-invalid' : '' ?>"
               value="<?= esc($form_values['username'], 'attr') ?>" maxlength="45" required>
    </div>

    <div class="mb-3">
        <label class="form-label" for="user-name"><?= esc(lang('Users.name')) ?></label>
        <input id="user-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
               value="<?= esc($form_values['name'], 'attr') ?>" maxlength="100" required>
    </div>

    <div class="mb-3">
        <label class="form-label" for="user-email"><?= esc(lang('Users.email')) ?></label>
        <input id="user-email" name="email" type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
               value="<?= esc($form_values['email'], 'attr') ?>" maxlength="100" required>
    </div>

    <div class="mb-3">
        <label class="form-label" for="user-role"><?= esc(lang('Users.role')) ?></label>
        <select id="user-role" name="role_id" class="form-select<?= isset($errors['role_id']) ? ' is-invalid' : '' ?>" required>
            <option value=""><?= esc(lang('Users.chooseRole')) ?></option>
            <?php foreach ($roles as $id => $label) : ?>
                <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['role_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label" for="user-status"><?= esc(lang('Users.status')) ?></label>
        <select id="user-status" name="status_id" class="form-select<?= isset($errors['status_id']) ? ' is-invalid' : '' ?>" required>
            <?php foreach ($statuses as $id => $label) : ?>
                <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['status_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label" for="user-password"><?= esc(lang('Gic.password')) ?></label>
        <input id="user-password" name="password" type="password" autocomplete="new-password"
               minlength="<?= esc((string) $passwordMin, 'attr') ?>" maxlength="<?= esc((string) $passwordMax, 'attr') ?>"
               class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
               <?= $passwordRequired ? 'required' : 'aria-describedby="user-password-help"' ?>>
        <?php if (! $passwordRequired) : ?>
            <div class="form-text" id="user-password-help"><?= esc(lang('Users.keepPassword')) ?></div>
        <?php endif ?>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit"><?= esc(lang('Users.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Users.back')) ?></a>
    </div>
</form>
<?= $this->endSection() ?>
