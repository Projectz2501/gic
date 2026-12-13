<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="card gic-crud-card article-editor" action="<?= esc($formUrl, 'attr') ?>" method="post" data-article-editor>
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <?= $this->include('article/editor') ?>
</form>
<script defer src="<?= esc($script, 'attr') ?>"></script>
<?= $this->endSection() ?>
