<?php if ($reports !== []) : ?>
    <section class="mt-4">
        <h2 class="h5"><?= esc(lang('Moderation.reportHistory')) ?></h2>
        <ul class="list-group">
            <?php foreach ($reports as $report) : ?>
                <li class="list-group-item">
                    <div class="fw-semibold"><?= esc($report['content_name']) ?> · <?= esc($report['type_name']) ?></div>
                    <p class="mb-1 text-break"><?= esc($report['description']) ?></p>
                    <small class="text-body-secondary"><?= esc($report['reporter'] ?? lang('Moderation.guest')) ?> · <?= esc($report['created_at']) ?></small>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
