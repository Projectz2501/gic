<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<div class="card gic-crud-card">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <div class="card-body">
        <dl class="mb-3">
            <?php foreach ($detailFields as $label => $value) : ?>
                <div class="row mb-2 align-items-baseline">
                    <dt class="col-md-4 col-xl-3"><?= esc($label) ?></dt>
                    <dd class="col-md-8 col-xl-9 mb-0 text-break"><?= esc($value) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <?php if ($textPayload !== null) : ?>
            <h2 class="h5 mt-4"><?= esc(lang('Content.text')) ?></h2>
            <pre class="text-break text-wrap mb-3"><?= esc($textPayload) ?></pre>
        <?php elseif ($mediaUrl !== null) : ?>
            <h2 class="h5 mt-4"><?= esc(lang('ContentVersion.preview')) ?></h2>
            <?php if ($mediaType === 'IMAGE') : ?>
                <img class="img-fluid rounded" src="<?= esc($mediaUrl, 'attr') ?>" alt="<?= esc($mediaLabel, 'attr') ?>">
            <?php elseif ($mediaType === 'AUDIO') : ?>
                <audio class="w-100" controls preload="metadata" aria-label="<?= esc($mediaLabel, 'attr') ?>"
                       src="<?= esc($mediaUrl, 'attr') ?>"></audio>
                <p class="form-text"><?= esc(lang('ContentVersion.playbackFallback')) ?></p>
            <?php elseif ($mediaType === 'VIDEO') : ?>
                <video class="gic-content-video d-block w-100" controls playsinline preload="metadata"
                       aria-label="<?= esc($mediaLabel, 'attr') ?>" src="<?= esc($mediaUrl, 'attr') ?>"></video>
                <p class="form-text"><?= esc(lang('ContentVersion.playbackFallback')) ?></p>
            <?php endif ?>
        <?php endif ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc($backLabel) ?></a>
            <?php if ($downloadUrl !== null) : ?>
                <a class="btn btn-outline-primary" href="<?= esc($downloadUrl, 'attr') ?>"><?= esc(lang('ContentVersion.download')) ?></a>
            <?php endif ?>
            <?php if ($detailActions['editUrl'] !== null) : ?>
                <a class="btn btn-outline-primary" href="<?= esc($detailActions['editUrl'], 'attr') ?>"><?= esc($detailActions['editLabel']) ?></a>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
