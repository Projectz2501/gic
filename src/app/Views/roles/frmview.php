<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<dl class="row rounded border bg-white p-3 mx-0">
    <dt class="col-sm-4"><?= esc(lang('Roles.name')) ?></dt>
    <dd class="col-sm-8"><?= esc($role['name']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Roles.status')) ?></dt>
    <dd class="col-sm-8"><?= esc($role['status_name']) ?></dd>
</dl>
<h2 class="h5 mt-4"><?= esc(lang('Roles.resources')) ?></h2>
<?= view('roles/_resources', ['groups' => $groups, 'selectable' => false]) ?>
<div class="d-flex flex-wrap gap-2 mt-4">
    <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Roles.back')) ?></a>
    <?= view('roles/_actions', ['editUrl' => $role['editUrl'], 'deleteUrl' => $role['deleteUrl']]) ?>
</div>
<?= $this->endSection() ?>
