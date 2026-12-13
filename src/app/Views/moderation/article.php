<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<article class="card gic-crud-card article-feed">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
        <p class="text-body-secondary mb-0 mt-2"><?= esc($status) ?></p>
    </div>
    <div class="card-body">
        <?php foreach ($items as $item) : ?>
            <section class="border-bottom pb-3 mb-3">
                <?= view('article/part', ['item' => $item]) ?>
                <div class="d-flex gap-2 align-items-center mt-2">
                    <span class="badge text-bg-secondary"><?= esc($item['status']) ?></span>
                    <?php if ($item['reviewUrl'] !== null) : ?>
                        <a class="small" href="<?= esc($item['reviewUrl'], 'attr') ?>"><?= esc(lang('Moderation.openVersion')) ?></a>
                    <?php endif ?>
                </div>
            </section>
        <?php endforeach ?>

        <?= $this->include('moderation/reports') ?>
        <?php if (! $canPublish) : ?>
            <p class="alert alert-warning mt-3"><?= esc(lang('Moderation.blockedArticle')) ?></p>
        <?php endif ?>
        <form class="d-flex flex-wrap gap-2 mt-3" method="post" action="<?= esc($decisionUrl, 'attr') ?>">
            <?= csrf_field() ?>
            <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Moderation.back')) ?></a>
            <button type="submit" name="decision" value="approve" class="btn btn-success"<?= $canPublish ? '' : ' disabled' ?>><?= esc($approveLabel) ?></button>
            <?php if ($canReject) : ?>
                <button type="submit" name="decision" value="reject" class="btn btn-danger"><?= esc(lang('Moderation.reject')) ?></button>
            <?php endif ?>
        </form>
    </div>
</article>
<?= $this->endSection() ?>
