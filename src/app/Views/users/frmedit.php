<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="card gic-crud-card" action="<?= esc($formUrl, 'attr') ?>" method="post">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <?php if ($errors !== []) : ?>
            <ul class="alert alert-danger ps-4" role="alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-username"><?= esc(lang('Gic.username')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="user-username" name="username" class="form-control<?= isset($errors['username']) ? ' is-invalid' : '' ?>"
                       value="<?= esc($form_values['username'], 'attr') ?>" maxlength="45" required>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-name"><?= esc(lang('Users.name')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="user-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                       value="<?= esc($form_values['name'], 'attr') ?>" maxlength="100" required>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-email"><?= esc(lang('Users.email')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="user-email" name="email" type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                       value="<?= esc($form_values['email'], 'attr') ?>" maxlength="100" required>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-role"><?= esc(lang('Users.role')) ?></label>
            <div class="col-md-8 col-xl-6">
                <select id="user-role" name="role_id" class="form-select<?= isset($errors['role_id']) ? ' is-invalid' : '' ?>"
                        required <?= $this->select2(lang('Users.chooseRole')) ?>>
                    <option value=""><?= esc(lang('Users.chooseRole')) ?></option>
                    <?php foreach ($roles as $id => $label) : ?>
                        <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['role_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-status"><?= esc(lang('Users.status')) ?></label>
            <div class="col-md-8 col-xl-6">
                <select id="user-status" name="status_id" class="form-select<?= isset($errors['status_id']) ? ' is-invalid' : '' ?>" required>
                    <?php foreach ($statuses as $id => $label) : ?>
                        <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['status_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="user-password"><?= esc(lang('Gic.password')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="user-password" name="password" type="password" autocomplete="new-password"
                       minlength="<?= esc((string) $passwordMin, 'attr') ?>" maxlength="<?= esc((string) $passwordMax, 'attr') ?>"
                       class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                       aria-describedby="user-password-help">
                <div class="form-text" id="user-password-help"><?= esc(lang('Users.keepPassword')) ?></div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="offset-md-4 offset-xl-3 col-md-auto d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Gic.cancel')) ?></a>
                <button class="btn btn-success" type="submit"><?= esc($saveLabel) ?></button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
