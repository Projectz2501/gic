<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc(lang('Article.add')) ?></a>
<?php endif ?>
<?php if ($rows === []) : ?>
    <p class="text-body-secondary"><?= esc(lang('Article.empty')) ?></p>
<?php else : ?>
    <div class="list-group mb-3">
        <?php foreach ($rows as $row) : ?>
            <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="text-break">
                    <strong><?= esc($row['title']) ?></strong>
                    <p class="small text-body-secondary mb-0"><?= esc($row['status_name']) ?></p>
                </div>
                <?= view('gic/crud/actions', ['actions' => $row['actions']]) ?>
            </div>
        <?php endforeach ?>
    </div>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
