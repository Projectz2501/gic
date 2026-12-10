<?= $this->extend('gic/crud/form') ?>

<?= $this->section('formFields') ?>
<?= $this->include('roles/_form_fields') ?>
<?= $this->endSection() ?>

<?= $this->section('formScripts') ?>
<script defer src="<?= esc($tabsScript, 'attr') ?>"></script>
<?= $this->endSection() ?>
