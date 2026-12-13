<div class="card-body">
    <?= csrf_field() ?>
    <?php if ($errors !== []) : ?>
        <ul class="alert alert-danger ps-4" role="alert">
            <?php foreach ($errors as $error) : ?>
                <li><?= esc($error) ?></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>

    <label class="form-label fw-semibold" for="article-title"><?= esc(lang('Article.titleField')) ?></label>
    <input id="article-title" class="form-control mb-3" name="title" maxlength="150" value="<?= esc($articleTitle, 'attr') ?>" required>
    <div class="form-check">
        <input id="article-anonymous" class="form-check-input" type="checkbox" name="is_anonymous"
               value="1" <?= $anonymous ? 'checked' : '' ?>>
        <label class="form-check-label" for="article-anonymous"><?= esc(lang('Article.markAnonymous')) ?></label>
    </div>

    <section class="mt-4"
             data-composition data-browse-url="<?= esc($browseUrl, 'attr') ?>"
             data-items="<?= esc(json_encode($items, JSON_INVALID_UTF8_SUBSTITUTE), 'attr') ?>"
             data-empty="<?= esc(lang('Article.emptyBrowse'), 'attr') ?>"
             data-failed="<?= esc(lang('Article.browseFailed'), 'attr') ?>"
             data-preview-label="<?= esc(lang('Article.preview'), 'attr') ?>"
             data-unavailable="<?= esc(lang('Article.unavailablePreview'), 'attr') ?>">
        <div class="article-editor-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h5 mb-0"><?= esc(lang('Article.contents')) ?></h2>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" type="button" data-open-browse><?= esc(lang('Article.browse')) ?></button>
                <button class="btn btn-outline-secondary" type="button" data-open-text><?= esc(lang('Article.quickText')) ?></button>
            </div>
        </div>

        <input type="hidden" name="composition" value="[]" data-composition-value>
        <p class="text-body-secondary" data-empty-composition><?= esc(lang('Article.emptyComposition')) ?></p>
        <ol class="article-composition list-unstyled d-grid gap-3" data-selected></ol>
        <div class="visually-hidden" aria-live="polite" data-editor-feedback></div>

        <dialog class="article-dialog" data-browse aria-labelledby="article-browse-title">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <h2 class="h5 mb-0" id="article-browse-title"><?= esc(lang('Article.browse')) ?></h2>
                <button type="button" class="btn-close" aria-label="<?= esc(lang('Article.close'), 'attr') ?>" data-close></button>
            </div>
            <label class="form-label" for="article-search"><?= esc(lang('Article.search')) ?></label>
            <input id="article-search" type="search" class="form-control mb-3" maxlength="100" data-search>
            <p class="text-body-secondary" role="status" data-browse-status hidden></p>
            <div class="d-grid gap-2" data-results></div>
            <button type="button" class="btn btn-outline-secondary mt-3" data-more hidden><?= esc(lang('Article.more')) ?></button>
        </dialog>

        <dialog class="article-dialog" data-quick-text aria-labelledby="article-quick-text-title">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <h2 class="h5 mb-0" id="article-quick-text-title"><?= esc(lang('Article.quickText')) ?></h2>
                <button type="button" class="btn-close" aria-label="<?= esc(lang('Article.close'), 'attr') ?>" data-close></button>
            </div>
            <label class="form-label" for="article-text-name"><?= esc(lang('Article.textName')) ?></label>
            <input id="article-text-name" class="form-control mb-3" maxlength="150" data-text-name>
            <label class="form-label" for="article-text"><?= esc(lang('Article.text')) ?></label>
            <textarea id="article-text" class="form-control mb-3" rows="6" data-text></textarea>
            <button type="button" class="btn btn-primary" data-add-text><?= esc(lang('Article.quickText')) ?></button>
        </dialog>

        <template data-item-template>
            <li class="article-editor-item border rounded p-3">
                <div class="article-editor-item-heading">
                    <span class="article-item-position" data-position aria-hidden="true"></span>
                    <div data-preview></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-move="-1"><?= esc(lang('Article.moveUp')) ?></button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-move="1"><?= esc(lang('Article.moveDown')) ?></button>
                    <button class="btn btn-sm btn-outline-danger" type="button" data-remove><?= esc(lang('Article.remove')) ?></button>
                </div>
            </li>
        </template>
        <template data-result-template>
            <div class="article-picker-result border rounded p-3">
                <div data-preview></div>
                <button class="btn btn-sm btn-primary" type="button" data-pick><?= esc(lang('Article.addContent')) ?></button>
            </div>
        </template>
    </section>

    <div class="article-editor-actions d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Gic.cancel')) ?></a>
        <button type="submit" class="btn btn-success"><?= esc(lang('Article.save')) ?></button>
    </div>
</div>
