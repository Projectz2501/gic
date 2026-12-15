<?php
$links = array_filter([
    'view' => [$actions['viewUrl'] ?? null, $actions['viewLabel'] ?? lang('Gic.view')],
    'edit' => [$actions['editUrl'] ?? null, $actions['editLabel'] ?? null],
    'versions' => [$actions['relatedUrl'] ?? null, $actions['relatedLabel'] ?? null],
    'download' => [$actions['downloadUrl'] ?? null, $actions['downloadLabel'] ?? null],
], static fn (array $link): bool => $link[0] !== null);
?>
<?php if ($links !== [] || isset($actions['deleteUrl'])) : ?>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($links as $icon => [$url, $label]) : ?>
            <a class="btn btn-outline-primary gic-icon-button" href="<?= esc($url, 'attr') ?>"
               title="<?= esc($label, 'attr') ?>" aria-label="<?= esc($label, 'attr') ?>">
                <span class="gic-action-icon gic-icon-<?= esc($icon, 'attr') ?>" aria-hidden="true"></span>
            </a>
        <?php endforeach ?>
        <?php if (isset($actions['deleteUrl'])) : ?>
            <form action="<?= esc($actions['deleteUrl'], 'attr') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger gic-icon-button"
                        title="<?= esc($actions['deleteLabel'], 'attr') ?>" aria-label="<?= esc($actions['deleteLabel'], 'attr') ?>">
                    <span class="gic-action-icon gic-icon-<?= esc($actions['deleteIcon'] ?? 'delete', 'attr') ?>" aria-hidden="true"></span>
                </button>
            </form>
        <?php endif ?>
    </div>
<?php endif ?>
