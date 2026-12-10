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
        <?= $this->renderSection('detailContent') ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc($backLabel) ?></a>
            <?= view('gic/crud/actions', $detailActions) ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
