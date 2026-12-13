<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<section class="gic-dashboard-section" aria-labelledby="dashboard-work">
    <h2 class="h5" id="dashboard-work"><?= esc(lang('Gic.yourWork')) ?></h2>
    <ul class="gic-dashboard-grid">
        <?php foreach ($workLinks as $link) : ?>
            <li><a class="gic-dashboard-card" href="<?= esc($link['url'], 'attr') ?>"><?= esc($link['label']) ?></a></li>
        <?php endforeach ?>
    </ul>
</section>
<?php if ($queues !== []) : ?>
    <section class="gic-dashboard-section" aria-labelledby="dashboard-queues">
        <h2 class="h5" id="dashboard-queues"><?= esc(lang('Gic.queues')) ?></h2>
        <ul class="gic-dashboard-grid">
            <?php foreach ($queues as $link) : ?>
                <li>
                    <a class="gic-dashboard-card" href="<?= esc($link['url'], 'attr') ?>">
                        <?= esc($link['label']) ?>
                        <span class="gic-queue-count"><?= esc((string) $link['count']) ?></span>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
<?= $this->endSection() ?>
