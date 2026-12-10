<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<dl class="row rounded border bg-white p-3 mx-0">
    <dt class="col-sm-4"><?= esc(lang('Gic.username')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['username']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Users.name')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['name']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Users.email')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['email']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Users.role')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['role_name']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Users.status')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['status_name']) ?></dd>
    <dt class="col-sm-4"><?= esc(lang('Users.created')) ?></dt>
    <dd class="col-sm-8"><?= esc($user['created_at']) ?></dd>
    <?php if ($user['updated_at'] !== null) : ?>
        <dt class="col-sm-4"><?= esc(lang('Users.updated')) ?></dt>
        <dd class="col-sm-8"><?= esc($user['updated_at']) ?></dd>
    <?php endif ?>
</dl>
<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Users.back')) ?></a>
    <?= view('users/actions', ['editUrl' => $user['editUrl'], 'deleteUrl' => $user['deleteUrl']]) ?>
</div>
<?= $this->endSection() ?>
