<!doctype html>
<html lang="<?= esc($locale, 'attr') ?>">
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
<body class="gic-shell <?= $publicLayout ? 'gic-shell-reader' : 'gic-shell-workspace' ?>"
      <?php if ($dataTableAssets !== null) : ?>
          data-gic-datatables="<?= esc(json_encode(lang('Widgets.table'), JSON_THROW_ON_ERROR), 'attr') ?>"
      <?php endif ?>
      <?php if ($select2Assets !== null) : ?>
          data-gic-select2-language="<?= esc(json_encode(lang('Widgets.select'), JSON_THROW_ON_ERROR), 'attr') ?>"
      <?php endif ?>>
    <a class="visually-hidden-focusable gic-skip-link" href="#main-content"><?= esc(lang('Gic.skipToContent')) ?></a>
    <?php if ($publicLayout) : ?>
        <header class="gic-reader-header">
            <div class="gic-reader-header-inner">
                <a class="gic-brand" href="<?= esc($contentUrl, 'attr') ?>"><?= esc(lang('Gic.brand')) ?></a>
                <nav aria-label="<?= esc(lang('Gic.navigation'), 'attr') ?>" class="gic-top-actions">
                    <div class="gic-feed-destinations">
                        <?= $this->include('gic/language_switch') ?>
                        <?php if ($showSignOut && $workspaceUrl !== null) : ?>
                            <a class="btn btn-primary" href="<?= esc($workspaceUrl, 'attr') ?>"><?= esc(lang('Gic.workspace')) ?></a>
                        <?php endif ?>
                    </div>
                    <?= $this->include('gic/session_action') ?>
                </nav>
            </div>
        </header>
    <?php else : ?>
        <aside class="gic-sidebar">
            <a class="gic-brand" href="<?= esc($workspaceUrl ?? $contentUrl, 'attr') ?>"><?= esc(lang('Gic.brand')) ?></a>
            <?= $this->include('gic/navigation') ?>
            <div class="gic-sidebar-controls">
                <?= $this->include('gic/language_switch') ?>
                <?= $this->include('gic/session_action') ?>
            </div>
        </aside>
        <header class="gic-mobile-header">
            <a class="gic-brand" href="<?= esc($workspaceUrl ?? $contentUrl, 'attr') ?>"><?= esc(lang('Gic.brand')) ?></a>
            <div class="gic-top-actions">
                <?= $this->include('gic/language_switch') ?>
                <button type="button" class="btn gic-menu-toggle" data-show-dialog="workspace-navigation"
                        aria-haspopup="dialog" aria-controls="workspace-navigation"><?= esc(lang('Gic.menu')) ?></button>
            </div>
        </header>
        <dialog class="gic-navigation-drawer" id="workspace-navigation" aria-labelledby="workspace-navigation-title">
            <div class="gic-drawer-heading">
                <h2 id="workspace-navigation-title"><?= esc(lang('Gic.workspace')) ?></h2>
                <button type="button" class="btn gic-menu-toggle" data-close-dialog><?= esc(lang('Gic.closeMenu')) ?></button>
            </div>
            <?= $this->include('gic/navigation') ?>
            <?= $this->include('gic/session_action') ?>
        </dialog>
    <?php endif ?>
    <main class="gic-main" id="main-content">
        <?php if ($breadcrumbs !== []) : ?>
            <nav aria-label="<?= esc(lang('Gic.breadcrumb'), 'attr') ?>">
                <ol class="breadcrumb small gic-breadcrumb mb-3">
                    <?php foreach ($breadcrumbs as $crumb) : ?>
                        <?php if ($crumb['url'] !== null) : ?>
                            <li class="breadcrumb-item"><a href="<?= esc($crumb['url'], 'attr') ?>"><?= esc($crumb['label']) ?></a></li>
                        <?php else : ?>
                            <li class="breadcrumb-item active" aria-current="page"><?= esc($crumb['label']) ?></li>
                        <?php endif ?>
                    <?php endforeach ?>
                </ol>
            </nav>
        <?php endif ?>
        <?php if (! $titleInCard) : ?>
            <h1><?= esc($title) ?></h1>
        <?php endif ?>
        <?php if ($message !== null) : ?>
            <p class="alert <?= esc($message['class'], 'attr') ?>" role="status"><?= esc($message['message']) ?></p>
        <?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
    <script defer src="<?= esc($dialogScript, 'attr') ?>"></script>
</body>
</html>
