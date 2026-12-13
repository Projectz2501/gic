<?php $isText = $item['text'] !== null; ?>
<figure class="article-part mb-0<?= $isText ? ' article-part-text' : '' ?><?= ($item['paired'] ?? false) ? ' article-part-paired' : '' ?>">
    <?php if ($item['mediaUrl'] !== null && $item['type'] === 'IMAGE') : ?>
        <?php if ($reader ?? false) : ?>
            <a class="article-image-stage" href="<?= esc($item['mediaUrl'], 'attr') ?>"
               aria-label="<?= esc(lang('Article.openImage', [$item['name']]), 'attr') ?>"
               aria-haspopup="dialog" aria-controls="article-image-dialog" data-preview-image>
                <img class="article-image" src="<?= esc($item['mediaUrl'], 'attr') ?>" alt="<?= esc($item['name'], 'attr') ?>" loading="lazy">
            </a>
        <?php else : ?>
            <img class="img-fluid rounded" src="<?= esc($item['mediaUrl'], 'attr') ?>" alt="<?= esc($item['name'], 'attr') ?>" loading="lazy">
        <?php endif ?>
    <?php elseif ($item['mediaUrl'] !== null && $item['type'] === 'VIDEO') : ?>
        <video class="gic-content-video rounded w-100" src="<?= esc($item['mediaUrl'], 'attr') ?>"
               aria-label="<?= esc($item['name'], 'attr') ?>" controls playsinline preload="none"></video>
    <?php elseif ($item['mediaUrl'] !== null && $item['type'] === 'AUDIO') : ?>
        <audio class="w-100" src="<?= esc($item['mediaUrl'], 'attr') ?>" aria-label="<?= esc($item['name'], 'attr') ?>"
               controls preload="none"></audio>
    <?php elseif (! $isText) : ?>
        <p class="text-body-secondary mb-0"><?= esc(lang('Article.unavailablePreview')) ?></p>
    <?php endif ?>
    <figcaption class="article-caption <?= $isText ? 'mb-2' : 'mt-2' ?>">
        <span class="fw-semibold"><?= esc($item['name']) ?></span>
        <?php if ($item['creator'] !== null) : ?>
            <span class="text-body-secondary"> · <?= esc($item['creator']) ?></span>
        <?php endif ?>
    </figcaption>
    <?php if ($isText) : ?>
        <div class="article-text"><?= esc($item['text']) ?></div>
    <?php endif ?>
</figure>
