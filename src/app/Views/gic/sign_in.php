<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="gic-sign-in" action="<?= esc($signIn, 'attr') ?>" method="post">
    <?= csrf_field() ?>
    <?php if ($errors !== []) : ?>
        <ul class="alert alert-danger" role="alert">
            <?php foreach ($errors as $error) : ?>
                <li><?= esc($error) ?></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <div class="mb-3">
        <label for="username" class="form-label"><?= esc(lang('Gic.username')) ?></label>
        <input id="username" name="username" class="form-control" value="<?= esc($username, 'attr') ?>"
               autocomplete="username" maxlength="45" required>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label"><?= esc(lang('Gic.password')) ?></label>
        <input id="password" name="password" type="password" class="form-control"
               autocomplete="current-password" required>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?= $this->include('gic/back_button') ?>
        <button class="btn btn-success ms-auto" type="submit"><?= esc(lang('Gic.signIn')) ?></button>
    </div>
</form>
<?= $this->endSection() ?>
