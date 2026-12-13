<form class="gic-language-switch" method="post" action="<?= esc($languageAction, 'attr') ?>"
      aria-label="<?= esc(lang('Gic.language'), 'attr') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="return_to" value="<?= esc($languageReturn, 'attr') ?>">
    <?php foreach ($languages as $language) : ?>
        <button type="submit" class="btn gic-language-button" name="locale" value="<?= esc($language['locale'], 'attr') ?>"
                aria-label="<?= esc($language['title'], 'attr') ?>" title="<?= esc($language['title'], 'attr') ?>"
                aria-pressed="<?= $locale === $language['locale'] ? 'true' : 'false' ?>">
            <img src="<?= esc($language['flag'], 'attr') ?>" width="28" height="19" alt="">
        </button>
    <?php endforeach ?>
</form>
