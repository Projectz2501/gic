<?php if ($relatedUrl !== null || $editUrl !== null) : ?>
    <div class="gic-content-actions-desktop d-flex flex-wrap gap-2">
        <?php if ($relatedUrl !== null) : ?>
            <a class="btn btn-outline-secondary" href="<?= esc($relatedUrl, 'attr') ?>"><?= esc($relatedLabel) ?></a>
        <?php endif ?>
        <?php if ($editUrl !== null) : ?>
            <a class="btn btn-outline-primary" href="<?= esc($editUrl, 'attr') ?>"><?= esc($editLabel) ?></a>
        <?php endif ?>
    </div>
    <details class="gic-content-more">
        <summary><?= esc(lang('Gic.more')) ?></summary>
        <ul class="gic-content-more-links">
            <?php if ($relatedUrl !== null) : ?>
                <li><a href="<?= esc($relatedUrl, 'attr') ?>"><?= esc($relatedLabel) ?></a></li>
            <?php endif ?>
            <?php if ($editUrl !== null) : ?>
                <li><a href="<?= esc($editUrl, 'attr') ?>"><?= esc($editLabel) ?></a></li>
            <?php endif ?>
        </ul>
    </details>
<?php endif ?>
