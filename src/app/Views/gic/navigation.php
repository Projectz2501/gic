<nav class="gic-navigation" aria-label="<?= esc(lang('Gic.navigation'), 'attr') ?>">
    <ul class="gic-nav-list">
        <?php foreach ($navigationLinks as $link) : ?>
            <li><a class="gic-menu-link" href="<?= esc($link['url'], 'attr') ?>"
                   <?= $link['active'] ? 'aria-current="page"' : '' ?>><?= esc($link['label']) ?></a></li>
        <?php endforeach ?>
        <?php foreach ($navigationGroups as $group) : ?>
            <li>
                <details<?= in_array(true, array_column($group['links'], 'active'), true) ? ' open' : '' ?>>
                    <summary class="gic-menu-link"><?= esc($group['label']) ?></summary>
                    <ul class="gic-submenu">
                        <?php foreach ($group['links'] as $link) : ?>
                            <li><a class="gic-menu-link" href="<?= esc($link['url'], 'attr') ?>"
                                   <?= $link['active'] ? 'aria-current="page"' : '' ?>><?= esc($link['label']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
