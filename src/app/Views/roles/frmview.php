<?= $this->extend('gic/crud/details') ?>

<?= $this->section('detailContent') ?>
<h2 class="h5 mt-4"><?= esc(lang('Roles.resources')) ?></h2>
<?= view('roles/_resources', ['groups' => $groups, 'selectable' => false]) ?>
<?= $this->endSection() ?>
