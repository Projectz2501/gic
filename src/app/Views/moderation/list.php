<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($rows === []) : ?>
    <p class="gic-empty-state"><?= esc(lang('Moderation.empty')) ?></p>
<?php else : ?>
    <ul class="list-group gic-queue-list mb-3">
        <?php foreach ($rows as $row) : ?>
            <li class="list-group-item">
                <a class="gic-queue-link" href="<?= esc($row['url'], 'attr') ?>">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start">
                        <span class="fw-semibold"><?= esc($row['name']) ?></span>
                        <?php if ($row['visibility'] !== null) : ?>
                            <span class="gic-visibility-status<?= $row['visibility']['visible'] ? '' : ' gic-visibility-status-held' ?>">
                                <?= esc($row['visibility']['label']) ?>
                            </span>
                        <?php endif ?>
                    </div>
                    <div class="text-body-secondary small"><?= esc($row['author']) ?> &#183; <?= esc($row['created_at']) ?></div>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
