<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="card gic-crud-card" action="<?= esc($formUrl, 'attr') ?>" method="post" enctype="multipart/form-data"
      data-original-type-id="<?= esc($originalTypeId, 'attr') ?>">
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
            <label class="col-md-4 col-xl-3 col-form-label" for="content-name"><?= esc(lang('Content.name')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="content-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                       value="<?= esc($form_values['name'], 'attr') ?>" maxlength="150" required>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-4 col-xl-3 col-form-label" for="content-type"><?= esc(lang('Content.type')) ?></label>
            <div class="col-md-8 col-xl-6">
                <select id="content-type" name="content_type_id" data-content-type
                        data-ajax--url="<?= esc($contentTypeUrl, 'attr') ?>" data-ajax--delay="250"
                        class="form-select<?= isset($errors['content_type_id']) ? ' is-invalid' : '' ?>"
                        required <?= $this->select2(lang('Content.chooseType')) ?>>
                    <option value=""><?= esc(lang('Content.chooseType')) ?></option>
                    <?php foreach ($contentTypes as $type) : ?>
                        <option value="<?= esc($type['id'], 'attr') ?>"
                                data-type-code="<?= esc($type['code'], 'attr') ?>"
                                data-type-accept="<?= esc($type['accept'], 'attr') ?>"
                                <?= $form_values['content_type_id'] === $type['id'] ? 'selected' : '' ?>><?= esc($type['text']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>

        <p class="form-text"><?= esc(lang('Content.newPayloadHint')) ?></p>
        <div class="row mb-3" data-content-text>
            <label class="col-md-4 col-xl-3 col-form-label" for="content-text"><?= esc(lang('Content.text')) ?></label>
            <div class="col-md-8 col-xl-6">
                <textarea id="content-text" name="text" rows="8"
                          class="form-control<?= isset($errors['text']) ? ' is-invalid' : '' ?>"><?= esc($form_values['text']) ?></textarea>
            </div>
        </div>

        <div class="row mb-3" data-content-media>
            <label class="col-md-4 col-xl-3 col-form-label" for="content-media"><?= esc(lang('Content.media')) ?></label>
            <div class="col-md-8 col-xl-6">
                <input id="content-media" name="media" type="file" aria-describedby="content-media-limit"
                       class="form-control<?= isset($errors['media']) ? ' is-invalid' : '' ?>">
                <div id="content-media-limit" class="form-text"><?= esc(lang('Content.uploadLimit')) ?></div>
            </div>
        </div>
        <div class="row mb-3">
            <div class="offset-md-4 offset-xl-3 col-md-8 col-xl-6">
                <div class="form-check">
                    <input type="hidden" name="is_anonymous" value="0">
                    <input id="content-is-anonymous" class="form-check-input" type="checkbox" name="is_anonymous"
                           value="1" <?= $form_values['is_anonymous'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="content-is-anonymous"><?= esc(lang('Content.isAnonymous')) ?></label>
                </div>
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
<script defer src="<?= esc($contentFormScript, 'attr') ?>"></script>
<?= $this->endSection() ?>
