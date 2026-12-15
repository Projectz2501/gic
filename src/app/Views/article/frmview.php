<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<article class="card gic-crud-card article-feed">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
        <p class="text-body-secondary mb-0 mt-2"><?= esc($status) ?></p>
    </div>
    <div class="card-body article-card-body">
        <?php foreach ($items as $item) : ?>
            <?= view('article/part', ['item' => $item]) ?>
        <?php endforeach ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?= $this->include('gic/back_button') ?>
            <?= view('gic/crud/actions', ['actions' => ['editUrl' => $editUrl, 'editLabel' => lang('Article.edit')]]) ?>
        </div>
    </div>
</article>
<?= $this->endSection() ?>
