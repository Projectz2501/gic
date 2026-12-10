<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="gic-sign-in rounded border bg-white p-3" action="<?= esc($formUrl, 'attr') ?>" method="post">
    <?= $this->include('users/_form_fields') ?>
</form>
<?= $this->endSection() ?>
