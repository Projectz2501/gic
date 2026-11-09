<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="alert alert-warning" role="alert">
    <h1 class="h4 mb-0">You don't have the permition</h1>
</div>
<a class="btn btn-primary" href="<?= esc(site_url(), 'attr') ?>">Back to home</a>
<?= $this->endSection() ?>
