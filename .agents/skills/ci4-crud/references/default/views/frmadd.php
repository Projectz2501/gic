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
            <label class="col-md-4 col-xl-3 col-form-label" for="crud-field"><?= esc($fieldLabel) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="crud-field" name="<?= esc($fieldName, 'attr') ?>"
                       class="form-control<?= isset($errors[$fieldName]) ? ' is-invalid' : '' ?>"
                       value="<?= esc($fieldValue, 'attr') ?>" maxlength="<?= esc($fieldLength, 'attr') ?>" required>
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
