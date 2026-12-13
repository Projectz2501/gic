<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> | <?= esc(lang('Gic.brand')) ?></title>
    <link rel="stylesheet" href="<?= esc($bootstrapCss, 'attr') ?>">
    <?php if ($dataTableAssets !== null) : ?>
        <link rel="stylesheet" href="<?= esc($dataTableAssets['css'], 'attr') ?>">
        <script defer src="<?= esc($dataTableAssets['core'], 'attr') ?>"></script>
        <script defer src="<?= esc($dataTableAssets['theme'], 'attr') ?>"></script>
        <script defer src="<?= esc($dataTableAssets['lists'], 'attr') ?>"></script>
    <?php endif ?>
    <?php if (($select2Assets = $this->select2Assets()) !== null) : ?>
        <?php foreach ($select2Assets['styles'] as $stylesheet) : ?>
            <link rel="stylesheet" href="<?= esc($stylesheet, 'attr') ?>">
        <?php endforeach ?>
        <?php foreach ($select2Assets['scripts'] as $script) : ?>
            <script defer src="<?= esc($script, 'attr') ?>"></script>
        <?php endforeach ?>
    <?php endif ?>
    <link rel="stylesheet" href="<?= esc($appCss, 'attr') ?>">
</head>
<body class="gic-shell">
    <nav class="gic-sidebar" aria-label="<?= esc(lang('Gic.navigation'), 'attr') ?>">
        <div>
            <a class="gic-brand" href="<?= esc($contentUrl, 'attr') ?>"><?= esc(lang('Gic.brand')) ?></a>
            <?php if ($contentListUrl !== null) : ?>
                <a class="gic-menu-link" href="<?= esc($contentListUrl, 'attr') ?>"><?= esc(lang('Content.title')) ?></a>
            <?php endif ?>
            <?php if ($articleListUrl !== null || $articleAddUrl !== null) : ?>
                <a class="gic-menu-link" href="<?= esc($articleListUrl ?? $articleAddUrl, 'attr') ?>"><?= esc(lang('Article.title')) ?></a>
            <?php endif ?>
            <?php if ($usersUrl !== null) : ?>
                <a class="gic-menu-link" href="<?= esc($usersUrl, 'attr') ?>"><?= esc(lang('Users.title')) ?></a>
            <?php endif ?>
            <?php if ($rolesUrl !== null) : ?>
                <a class="gic-menu-link" href="<?= esc($rolesUrl, 'attr') ?>"><?= esc(lang('Roles.title')) ?></a>
            <?php endif ?>
            <?php foreach ($moderationMenus as $menu) : ?>
                <details>
                    <summary class="gic-menu-link"><?= esc($menu['label']) ?></summary>
                    <ul class="gic-submenu">
                        <?php foreach ($menu['links'] as $link) : ?>
                            <li><a class="gic-menu-link" href="<?= esc($link['url'], 'attr') ?>"><?= esc($link['label']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            <?php endforeach ?>
            <?php if ($masterdataLinks !== []) : ?>
                <details<?= $masterdataOpen ? ' open' : '' ?>>
                    <summary class="gic-menu-link"><?= esc(lang('Masterdata.title')) ?></summary>
                    <ul class="gic-submenu">
                        <?php foreach ($masterdataLinks as $link) : ?>
                            <li><a class="gic-menu-link" href="<?= esc($link['url'], 'attr') ?>"><?= esc($link['label']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            <?php endif ?>
        </div>
        <?php if ($showSignOut) : ?>
            <form method="post" action="<?= esc($sessionAction, 'attr') ?>">
                <?= csrf_field() ?>
                <button class="gic-session-action btn" type="submit"><?= esc(lang('Gic.signOut')) ?></button>
            </form>
        <?php else : ?>
            <a class="gic-session-action btn" href="<?= esc($sessionAction, 'attr') ?>"><?= esc(lang('Gic.signIn')) ?></a>
        <?php endif ?>
    </nav>
    <main class="gic-main">
        <?php if (! $titleInCard) : ?>
            <h1><?= esc($title) ?></h1>
        <?php endif ?>
        <?php if ($message !== null) : ?>
            <p class="alert <?= esc($message['class'], 'attr') ?>" role="status"><?= esc($message['message']) ?></p>
        <?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
</body>
</html>
