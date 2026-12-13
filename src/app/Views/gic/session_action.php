<?php if ($showSignOut) : ?>
    <form method="post" class="gic-account" action="<?= esc($sessionAction, 'attr') ?>">
        <?= csrf_field() ?>
        <button class="gic-session-action btn" type="submit"><?= esc(lang('Gic.signOut')) ?></button>
    </form>
<?php else : ?>
    <a class="gic-session-action btn" href="<?= esc($sessionAction, 'attr') ?>"><?= esc(lang('Gic.signIn')) ?></a>
<?php endif ?>
