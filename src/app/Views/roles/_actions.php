<div class="d-flex flex-wrap gap-2">
    <?php if ($editUrl !== null) : ?>
        <a class="btn btn-outline-primary" href="<?= esc($editUrl, 'attr') ?>"><?= esc(lang('Roles.edit')) ?></a>
    <?php endif ?>
    <?php if ($deleteUrl !== null) : ?>
        <form action="<?= esc($deleteUrl, 'attr') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger"><?= esc(lang('Roles.delete')) ?></button>
        </form>
    <?php endif ?>
</div>
