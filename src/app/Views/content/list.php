<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc($addLabel) ?></a>
<?php endif ?>
<div class="gic-content-library" data-datatable-list>
    <div class="gic-mobile-sort align-items-center gap-2" data-list-sort hidden>
        <label class="form-label mb-0" for="content-sort"><?= esc(lang('Gic.sortBy')) ?></label>
        <select id="content-sort" class="form-select">
            <?php foreach (array_values($listColumns) as $index => $label) : ?>
                <option value="<?= esc((string) $index, 'attr') ?>:asc"><?= esc($label) ?> &#183; <?= esc(lang('Gic.ascending')) ?></option>
                <option value="<?= esc((string) $index, 'attr') ?>:desc"><?= esc($label) ?> &#183; <?= esc(lang('Gic.descending')) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <p class="alert alert-danger" role="alert" data-list-error hidden><?= esc(lang('Gic.listLoadFailed')) ?></p>
    <div class="table-responsive rounded border bg-white">
        <table class="table table-bordered align-middle mb-0"
               data-mobile-cards role="table" data-datatable-url="<?= esc($dataTableUrl, 'attr') ?>"
               data-start="<?= esc((string) $dataTableStart, 'attr') ?>"
               data-empty="<?= esc($emptyMessage, 'attr') ?>"
               data-no-matches="<?= esc(lang('Gic.listNoMatches'), 'attr') ?>">
            <thead class="table-light" role="rowgroup">
                <tr role="row">
                    <?php foreach ($listColumns as $field => $label) : ?>
                        <th role="columnheader" scope="col" data-field="<?= esc($field, 'attr') ?>"<?= $field === $recordLinkColumn ? ' data-record-link' : '' ?>><?= esc($label) ?></th>
                    <?php endforeach ?>
                    <?php if ($showActions) : ?>
                        <th role="columnheader" scope="col" data-field="actions"><?= esc(lang('Gic.actions')) ?></th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ($rows as $row) : ?>
                    <tr role="row">
                        <?php foreach ($listColumns as $field => $label) : ?>
                            <?php if ($field === $recordLinkColumn) : ?>
                                <th role="rowheader" scope="row" class="gic-content-name">
                                    <?php if ($row['viewUrl'] !== null) : ?>
                                        <a href="<?= esc($row['viewUrl'], 'attr') ?>"><?= esc($row[$field]) ?></a>
                                    <?php else : ?>
                                        <?= esc($row[$field]) ?>
                                    <?php endif ?>
                                </th>
                            <?php else : ?>
                                <td role="cell" class="gic-content-meta" data-mobile-label="<?= esc($label, 'attr') ?>"><?= esc($row[$field]) ?></td>
                            <?php endif ?>
                        <?php endforeach ?>
                        <?php if ($showActions) : ?>
                            <td role="cell" class="gic-content-actions"><?= view('content/list_actions', $row['actions']) ?></td>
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
