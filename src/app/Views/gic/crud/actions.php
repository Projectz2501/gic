<?php if ($editUrl !== null || $deleteUrl !== null) : ?>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($editUrl !== null) : ?>
            <a class="btn btn-outline-primary" href="<?= esc($editUrl, 'attr') ?>"><?= esc($editLabel) ?></a>
        <?php endif ?>
        <?php if ($deleteUrl !== null) : ?>
            <form action="<?= esc($deleteUrl, 'attr') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger"><?= esc($deleteLabel) ?></button>
            </form>
        <?php endif ?>
    </div>
<?php endif ?>
