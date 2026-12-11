<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="card gic-crud-card" action="<?= esc($formUrl, 'attr') ?>" method="post" enctype="multipart/form-data">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <p><?= esc(lang('ContentVersion.forContent', [$parentName])) ?></p>
        <?php if ($errors !== []) : ?>
            <ul class="alert alert-danger ps-4" role="alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="version-name"><?= esc(lang('ContentVersion.name')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="version-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                       value="<?= esc($form_values['name'], 'attr') ?>" maxlength="150" required>
            </div>
        </div>

        <?php if ($isText) : ?>
            <div class="row mb-3">
                <label class="col-md-4 col-xl-3 col-form-label" for="version-text"><?= esc(lang('Content.text')) ?></label>
                <div class="col-md-8 col-xl-6">
                    <textarea id="version-text" name="text" rows="8" <?= $needsPayload ? 'required' : '' ?>
                              class="form-control<?= isset($errors['text']) ? ' is-invalid' : '' ?>"><?= esc($form_values['text']) ?></textarea>
                </div>
            </div>
        <?php else : ?>
            <div class="row mb-3">
                <label class="col-md-4 col-xl-3 col-form-label" for="version-media"><?= esc(lang('Content.media')) ?></label>
                <div class="col-md-8 col-xl-6">
                    <input id="version-media" name="media" type="file" accept="<?= esc($accept, 'attr') ?>" <?= $needsPayload ? 'required' : '' ?>
                           aria-describedby="version-media-limit"
                           class="form-control<?= isset($errors['media']) ? ' is-invalid' : '' ?>">
                    <div id="version-media-limit" class="form-text">
                        <?= esc(lang('Content.uploadLimit')) ?>
                        <?php if (! $needsPayload) : ?><?= esc(lang('ContentVersion.reuseMedia')) ?><?php endif ?>
                    </div>
                </div>
            </div>
        <?php endif ?>
        <div class="row mt-3">
            <div class="offset-md-4 offset-xl-3 col-md-auto d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Gic.cancel')) ?></a>
                <button class="btn btn-success" type="submit"><?= esc($saveLabel) ?></button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
