<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($rows === []) : ?>
    <p class="gic-empty-state"><?= esc(lang('Moderation.empty')) ?></p>
<?php else : ?>
    <ul class="list-group mb-3">
        <?php foreach ($rows as $row) : ?>
            <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="text-break">
                    <div class="d-flex flex-wrap align-items-baseline gap-2">
                        <span class="fw-semibold"><?= esc($row['name']) ?></span>
                        <?php if ($row['visibility'] !== null) : ?>
                            <span class="gic-visibility-status<?= $row['visibility']['visible'] ? '' : ' gic-visibility-status-held' ?>">
                                <?= esc($row['visibility']['label']) ?>
                            </span>
                        <?php endif ?>
                    </div>
                    <div class="text-body-secondary small"><?= esc($row['author']) ?> &#183; <?= esc($row['created_at']) ?></div>
                </div>
                <?= view('gic/crud/actions', ['actions' => $row['actions']]) ?>
            </li>
        <?php endforeach ?>
    </ul>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
