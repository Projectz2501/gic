<figure class="article-part mb-0">
    <?php if ($item['text'] !== null) : ?>
        <div class="article-text"><?= esc($item['text']) ?></div>
    <?php elseif ($item['mediaUrl'] !== null && $item['type'] === 'IMAGE') : ?>
        <img class="img-fluid rounded" src="<?= esc($item['mediaUrl'], 'attr') ?>" alt="<?= esc($item['name'], 'attr') ?>" loading="lazy">
    <?php elseif ($item['mediaUrl'] !== null && $item['type'] === 'VIDEO') : ?>
        <video class="gic-content-video rounded w-100" src="<?= esc($item['mediaUrl'], 'attr') ?>"
               aria-label="<?= esc($item['name'], 'attr') ?>" controls playsinline preload="none"></video>
    <?php elseif ($item['mediaUrl'] !== null && $item['type'] === 'AUDIO') : ?>
        <audio class="w-100" src="<?= esc($item['mediaUrl'], 'attr') ?>" aria-label="<?= esc($item['name'], 'attr') ?>"
               controls preload="none"></audio>
    <?php else : ?>
        <p class="text-body-secondary mb-0"><?= esc(lang('Article.unavailablePreview')) ?></p>
    <?php endif ?>
    <figcaption class="article-caption mt-2">
        <span class="fw-semibold"><?= esc($item['name']) ?></span>
        <?php if ($item['creator'] !== null) : ?>
            <span class="text-body-secondary"> · <?= esc($item['creator']) ?></span>
        <?php endif ?>
    </figcaption>
</figure>
