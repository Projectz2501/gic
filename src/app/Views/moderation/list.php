<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($rows === []) : ?>
    <p class="text-body-secondary"><?= esc(lang('Moderation.empty')) ?></p>
<?php else : ?>
    <ul class="list-group mb-3">
        <?php foreach ($rows as $row) : ?>
            <li class="list-group-item py-3">
                <a class="fw-semibold" href="<?= esc($row['url'], 'attr') ?>"><?= esc($row['name']) ?></a>
                <div class="text-body-secondary small"><?= esc($row['author']) ?> · <?= esc($row['created_at']) ?></div>
            </li>
        <?php endforeach ?>
    </ul>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
