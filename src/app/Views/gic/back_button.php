<?php if ($backUrl !== null) : ?>
    <a class="btn btn-outline-secondary gic-page-back" href="<?= esc($backUrl, 'attr') ?>">
        <span aria-hidden="true">&#8592;</span><?= esc(lang('Gic.back')) ?>
    </a>
<?php endif ?>
