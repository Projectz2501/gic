<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<article class="card gic-crud-card article-feed">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
        <p class="text-body-secondary mb-0 mt-2"><?= esc($status) ?></p>
    </div>
    <div class="card-body">
        <?= view('article/part', ['item' => $preview]) ?>
        <?php if ($aiAnalysisScript !== null) : ?>
            <div class="mt-3" data-ai-analysis
                 data-media-url="<?= esc($preview['mediaUrl'], 'attr') ?>"
                 data-media-type="<?= esc($preview['type'], 'attr') ?>"
                 data-messages="<?= esc(json_encode(lang('Moderation.aiAnalysis'), JSON_THROW_ON_ERROR), 'attr') ?>">
                <button type="button" class="btn btn-outline-secondary" data-analyze-media>
                    <?= esc(lang('Moderation.aiAnalysis.button')) ?>
                </button>
                <p class="small text-body-secondary mt-2 mb-0"><?= esc(lang('Moderation.aiAnalysis.advisory')) ?></p>
                <div class="small mt-2" role="status" aria-atomic="true" data-analysis-result></div>
            </div>
            <script type="module" src="<?= esc($aiAnalysisScript, 'attr') ?>"></script>
        <?php endif ?>
        <?= $this->include('moderation/reports') ?>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
            <?= $this->include('gic/back_button') ?>
            <div class="ms-auto d-flex flex-wrap justify-content-end align-items-center gap-2">
                <button type="button" class="btn btn-danger" data-show-dialog="reject-version"><?= esc(lang('Moderation.reject')) ?></button>
                <form method="post" action="<?= esc($decisionUrl, 'attr') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-success" name="decision" value="approve" type="submit"><?= esc(lang('Moderation.approve')) ?></button>
                </form>
            </div>
        </div>
    </div>
</article>

<dialog id="reject-version" class="article-dialog" aria-labelledby="reject-version-title"<?= $showRejection ? ' data-reopen-dialog' : '' ?>>
    <h2 class="h5 mb-3" id="reject-version-title"><?= esc(lang('Moderation.rejectVersion')) ?></h2>
    <form method="post" action="<?= esc($decisionUrl, 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="decision" value="reject">
        <?php if ($errors !== []) : ?>
            <ul class="alert alert-danger ps-4" role="alert">
                <?php foreach ($errors as $error) : ?><li><?= esc($error) ?></li><?php endforeach ?>
            </ul>
        <?php endif ?>
        <label for="rejection-type" class="form-label"><?= esc(lang('Moderation.reportType')) ?></label>
        <select id="rejection-type" class="form-select mb-3" name="report_type_id" required>
            <option value=""><?= esc(lang('Moderation.chooseReportType')) ?></option>
            <?php foreach ($types as $type) : ?>
                <option value="<?= esc((string) $type['report_type_id'], 'attr') ?>"<?= $reportTypeId === (string) $type['report_type_id'] ? ' selected' : '' ?>><?= esc($type['name']) ?></option>
            <?php endforeach ?>
        </select>
        <label for="rejection-reason" class="form-label"><?= esc(lang('Moderation.reason')) ?></label>
        <textarea id="rejection-reason" class="form-control mb-3" name="description" rows="4" maxlength="255" required><?= esc($description) ?></textarea>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn gic-page-back" data-close-dialog><?= esc(lang('Moderation.back')) ?></button>
            <button type="submit" class="btn btn-danger ms-auto"><?= esc(lang('Moderation.reject')) ?></button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>
