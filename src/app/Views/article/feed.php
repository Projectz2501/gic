<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<div class="article-feed reader-feed<?= $guide === [] ? '' : ' reader-feed-with-guide' ?>">
    <?php if ($guide !== []) : ?>
        <nav class="article-guide" aria-label="<?= esc(lang('Article.feedGuide'), 'attr') ?>">
            <ol class="list-unstyled mb-0">
                <?php foreach ($guide as $entry) : ?>
                    <li><a href="<?= esc($entry['url'], 'attr') ?>"><?= esc($entry['title']) ?></a></li>
                <?php endforeach ?>
            </ol>
        </nav>
    <?php endif ?>
    <div class="reader-feed-articles">
        <?php if ($cards === []) : ?>
            <p class="gic-empty-state"><?= esc(lang('Article.emptyFeed')) ?></p>
        <?php endif ?>
        <?php foreach ($cards as $card) : ?>
            <article id="article-<?= esc((string) $card['id'], 'attr') ?>" class="card article-card mb-4" tabindex="-1">
                <header class="card-header article-card-header">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <h2><?= esc($card['title']) ?></h2>
                        <button type="button" class="btn btn-danger article-report" aria-label="<?= esc(lang('Article.report'), 'attr') ?>"
                                title="<?= esc(lang('Article.report'), 'attr') ?>" data-show-dialog="report-<?= esc((string) $card['id'], 'attr') ?>"
                                <?= $card['items'] === [] ? 'disabled' : '' ?>><span aria-hidden="true">&#9873;</span></button>
                    </div>
                    <p class="article-byline mb-0">
                        <span><?= esc($card['author']) ?></span>
                        <span aria-hidden="true"> · </span>
                        <time datetime="<?= esc($card['dateTime'], 'attr') ?>"><?= esc($card['date']) ?></time>
                    </p>
                </header>
                <div class="card-body article-card-body">
                    <?php foreach ($card['items'] as $item) : ?>
                        <?= view('article/part', ['item' => $item, 'reader' => true]) ?>
                    <?php endforeach ?>
                </div>
            </article>
            <dialog id="report-<?= esc((string) $card['id'], 'attr') ?>" class="article-dialog article-report-dialog"
                    aria-label="<?= esc(lang('Article.report'), 'attr') ?>"<?= $card['showReport'] ? ' data-reopen-dialog' : '' ?>>
                <h2 class="h5 mb-3"><?= esc(lang('Article.report')) ?></h2>
                <form method="post" action="<?= esc($card['reportUrl'], 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="page" value="<?= esc((string) $page, 'attr') ?>">
                    <?php if ($card['reportErrors'] !== []) : ?>
                        <ul class="alert alert-danger ps-4" role="alert">
                            <?php foreach ($card['reportErrors'] as $error) : ?><li><?= esc($error) ?></li><?php endforeach ?>
                        </ul>
                    <?php endif ?>
                    <fieldset class="mb-3">
                        <legend class="fs-6"><?= esc(lang('Moderation.reportPieces')) ?></legend>
                        <?php foreach ($card['items'] as $item) : ?>
                            <label class="form-check article-report-option">
                                <input type="checkbox" class="form-check-input" name="versions[]"
                                       value="<?= esc((string) $item['versionId'], 'attr') ?>"
                                       <?= in_array($item['versionId'], $card['reportSelection'], true) ? 'checked' : '' ?>>
                                <span class="form-check-label"><?= esc($item['name']) ?></span>
                            </label>
                        <?php endforeach ?>
                    </fieldset>
                    <label class="form-label" for="report-reason-<?= esc((string) $card['id'], 'attr') ?>"><?= esc(lang('Moderation.reason')) ?></label>
                    <textarea class="form-control mb-3" id="report-reason-<?= esc((string) $card['id'], 'attr') ?>"
                              name="description" rows="4" maxlength="255" required><?= esc($card['reportDescription']) ?></textarea>
                    <div class="article-dialog-actions d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn gic-page-back" data-close-dialog><?= esc(lang('Moderation.back')) ?></button>
                        <button type="submit" class="btn btn-success ms-auto"><?= esc(lang('Moderation.submit')) ?></button>
                    </div>
                </form>
            </dialog>
        <?php endforeach ?>
        <?= $pagination ?>
    </div>
</div>
<dialog id="article-image-dialog" class="article-dialog article-image-dialog"
        aria-label="<?= esc(lang('Article.imagePreview'), 'attr') ?>">
    <img alt="">
    <div class="article-image-dialog-actions">
        <button type="button" class="btn gic-page-back" data-close-dialog autofocus><?= esc(lang('Article.back')) ?></button>
    </div>
</dialog>
<?= $this->endSection() ?>
