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
                <?php foreach ($errors as $field => $error) : ?>
                    <li id="type-error-<?= esc($field, 'attr') ?>"><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <?php foreach (['code', 'name'] as $field) : ?>
            <div class="row mb-3">
                <label class="col-md-4 col-xl-3 col-form-label" for="type-<?= esc($field, 'attr') ?>">
                    <?= esc(lang('Masterdata.' . $field)) ?>
                </label>
                <div class="col-md-8 col-xl-6">
                    <input id="type-<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>" type="text"
                           class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>"
                           value="<?= esc($form_values[$field], 'attr') ?>" maxlength="<?= esc((string) $fieldLength, 'attr') ?>" required
                           <?php if (isset($errors[$field])) : ?>aria-invalid="true" aria-describedby="type-error-<?= esc($field, 'attr') ?>"<?php endif ?>>
                </div>
            </div>
        <?php endforeach ?>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="type-status"><?= esc(lang('Masterdata.status')) ?></label>
            <div class="col-md-8 col-xl-6">
                <select id="type-status" name="status_id" class="form-select<?= isset($errors['status_id']) ? ' is-invalid' : '' ?>" required
                        <?php if (isset($errors['status_id'])) : ?>aria-invalid="true" aria-describedby="type-error-status_id"<?php endif ?>>
                    <option value=""><?= esc(lang('Masterdata.chooseStatus')) ?></option>
                    <?php foreach ($statuses as $id => $label) : ?>
                        <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['status_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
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
