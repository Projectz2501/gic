<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="rounded border bg-white p-3" action="<?= esc($formUrl, 'attr') ?>" method="post">
    <?= $this->include('roles/_form_fields') ?>
</form>
<script defer src="<?= esc($tabsScript, 'attr') ?>"></script>
<?= $this->endSection() ?>
