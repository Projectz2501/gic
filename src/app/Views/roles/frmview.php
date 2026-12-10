<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<div class="card gic-crud-card">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <div class="card-body">
        <dl class="mb-3">
            <?php foreach ($detailFields as $label => $value) : ?>
                <div class="row mb-2 align-items-baseline">
                    <dt class="col-md-4 col-xl-3"><?= esc($label) ?></dt>
                    <dd class="col-md-8 col-xl-9 mb-0 text-break"><?= esc($value) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <h2 class="h5 mt-4"><?= esc(lang('Roles.resources')) ?></h2>
        <?php if ($groups === []) : ?>
            <p class="text-body-secondary"><?= esc(lang('Roles.noResources')) ?></p>
        <?php else : ?>
            <ul class="list-group">
                <?php foreach ($groups as $module => $resources) : ?>
                    <li class="list-group-item">
                        <h3 class="h6 mb-2"><?= esc($module) ?></h3>
                        <ul class="list-unstyled mb-0 ps-3">
                            <?php foreach ($resources as $resource) : ?>
                                <li class="mb-2">
                                    <?= esc($resource['name']) ?>
                                    <code class="ms-1"><?= esc($resource['code']) ?></code>
                                    <?php if ($resource['availability'] !== null) : ?>
                                        <small class="ms-1 text-body-secondary"><?= esc($resource['availability']) ?></small>
                                    <?php endif ?>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc($backLabel) ?></a>
            <?php if ($detailActions['editUrl'] !== null || $detailActions['deleteUrl'] !== null) : ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($detailActions['editUrl'] !== null) : ?>
                        <a class="btn btn-outline-primary" href="<?= esc($detailActions['editUrl'], 'attr') ?>"><?= esc($detailActions['editLabel']) ?></a>
                    <?php endif ?>
                    <?php if ($detailActions['deleteUrl'] !== null) : ?>
                        <form action="<?= esc($detailActions['deleteUrl'], 'attr') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger"><?= esc($detailActions['deleteLabel']) ?></button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
