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
                <div>
                    <?php if ($row['viewUrl'] !== null) : ?>
                        <a class="fw-semibold" href="<?= esc($row['viewUrl'], 'attr') ?>"><?= esc($row['title']) ?></a>
                    <?php else : ?>
                        <strong><?= esc($row['title']) ?></strong>
                    <?php endif ?>
                    <p class="small text-body-secondary mb-0"><?= esc($row['status_name']) ?></p>
                </div>
                <?php if ($row['editUrl'] !== null) : ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= esc($row['editUrl'], 'attr') ?>"><?= esc(lang('Article.edit')) ?></a>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
