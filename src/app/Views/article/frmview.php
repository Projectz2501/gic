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
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Article.back')) ?></a>
            <?php if ($editUrl !== null) : ?>
                <a class="btn btn-outline-primary" href="<?= esc($editUrl, 'attr') ?>"><?= esc(lang('Article.edit')) ?></a>
            <?php endif ?>
        </div>
    </div>
</article>
<?= $this->endSection() ?>
