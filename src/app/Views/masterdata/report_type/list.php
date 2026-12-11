<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc($addLabel) ?></a>
<?php endif ?>
<div data-datatable-list>
    <p class="alert alert-danger" role="alert" data-list-error hidden><?= esc(lang('Gic.listLoadFailed')) ?></p>
    <div class="table-responsive rounded border bg-white">
        <table class="table table-bordered align-middle mb-0"
               data-datatable-url="<?= esc($dataTableUrl, 'attr') ?>"
               data-start="<?= esc((string) $dataTableStart, 'attr') ?>"
               data-empty="<?= esc($emptyMessage, 'attr') ?>"
               data-no-matches="<?= esc(lang('Gic.listNoMatches'), 'attr') ?>">
            <thead class="table-light">
                <tr>
                    <?php foreach ($listColumns as $field => $label) : ?>
                        <th scope="col" data-field="<?= esc($field, 'attr') ?>"<?= $field === $recordLinkColumn ? ' data-record-link' : '' ?>><?= esc($label) ?></th>
                    <?php endforeach ?>
                    <?php if ($showActions) : ?>
                        <th scope="col" data-field="actions"><?= esc(lang('Gic.actions')) ?></th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <tr>
                        <?php foreach ($listColumns as $field => $label) : ?>
                            <?php if ($field === $recordLinkColumn) : ?>
                                <th scope="row">
                                    <?php if ($row['viewUrl'] !== null) : ?>
                                        <a href="<?= esc($row['viewUrl'], 'attr') ?>"><?= esc($row[$field]) ?></a>
                                    <?php else : ?>
                                        <?= esc($row[$field]) ?>
                                    <?php endif ?>
                                </th>
                            <?php else : ?>
                                <td><?= esc($row[$field]) ?></td>
                            <?php endif ?>
                        <?php endforeach ?>
                        <?php if ($showActions) : ?>
                            <td>
                                <?php $actions = $row['actions']; ?>
                                <?php if ($actions['editUrl'] !== null || $actions['deleteUrl'] !== null) : ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php if ($actions['editUrl'] !== null) : ?>
                                            <a class="btn btn-outline-primary" href="<?= esc($actions['editUrl'], 'attr') ?>"><?= esc($actions['editLabel']) ?></a>
                                        <?php endif ?>
                                        <?php if ($actions['deleteUrl'] !== null) : ?>
                                            <form action="<?= esc($actions['deleteUrl'], 'attr') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger"><?= esc($actions['deleteLabel']) ?></button>
                                            </form>
                                        <?php endif ?>
                                    </div>
                                <?php endif ?>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div data-list-fallback>
        <?php if ($rows === []) : ?>
            <p class="mt-3"><?= esc($emptyMessage) ?></p>
        <?php else : ?>
            <?= $pagination ?>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
