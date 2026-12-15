<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<article class="card gic-crud-card article-feed">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
        <?php if ($visibility !== null) : ?>
            <p class="gic-visibility-status mt-2 mb-0<?= $visibility['visible'] ? '' : ' gic-visibility-status-held' ?>"><?= esc($visibility['label']) ?></p>
        <?php else : ?>
            <p class="text-body-secondary mb-0 mt-2"><?= esc($status) ?></p>
        <?php endif ?>
    </div>
    <div class="card-body">
        <?php if (! $canPublish) : ?>
            <div class="gic-moderation-blockers rounded p-3 mb-4">
                <h2 class="h5"><?= esc(lang('Moderation.publicationBlocked')) ?></h2>
                <p class="<?= $blockers === [] ? 'mb-0' : 'mb-2' ?>"><?= esc(lang('Moderation.blockedArticle')) ?></p>
                <?php if ($blockers !== []) : ?>
                    <ul class="mb-0">
                        <?php foreach ($blockers as $blocker) : ?>
                            <li>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="text-break">
                                        <?= esc($blocker['name']) ?>
                                        <span class="text-body-secondary"> &#183; <?= esc($blocker['status']) ?></span>
                                    </span>
                                    <?= view('gic/crud/actions', ['actions' => ['viewUrl' => $blocker['url']]]) ?>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        <?php endif ?>
        <?php foreach ($items as $item) : ?>
            <section class="border-bottom pb-3 mb-3" id="<?= esc($item['id'], 'attr') ?>">
                <?= view('article/part', ['item' => $item]) ?>
                <div class="d-flex gap-2 align-items-center mt-2">
                    <span class="badge text-bg-secondary"><?= esc($item['status']) ?></span>
                    <?= view('gic/crud/actions', ['actions' => ['viewUrl' => $item['reviewUrl'], 'viewLabel' => lang('Moderation.openVersion')]]) ?>
                </div>
            </section>
        <?php endforeach ?>

        <?= $this->include('moderation/reports') ?>
        <form class="d-flex flex-wrap align-items-center gap-2 mt-3" method="post" action="<?= esc($decisionUrl, 'attr') ?>">
            <?= csrf_field() ?>
            <?= $this->include('gic/back_button') ?>
            <div class="ms-auto d-flex flex-wrap justify-content-end align-items-center gap-2">
                <?php if ($canReject) : ?>
                    <button type="submit" name="decision" value="reject" class="btn btn-danger"><?= esc(lang('Moderation.reject')) ?></button>
                <?php endif ?>
                <button type="submit" name="decision" value="approve" class="btn btn-success"<?= $canPublish ? '' : ' disabled' ?>><?= esc($approveLabel) ?></button>
            </div>
        </form>
    </div>
</article>
<?= $this->endSection() ?>
