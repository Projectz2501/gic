<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc(lang('Roles.add')) ?></a>
<?php endif ?>
<div data-datatable-list>
    <p class="alert alert-danger" role="alert" data-list-error hidden><?= esc(lang('Gic.listLoadFailed')) ?></p>
    <div class="table-responsive rounded border bg-white">
        <table class="table align-middle mb-0"
               data-datatable-url="<?= esc($dataTableUrl, 'attr') ?>"
               data-start="<?= esc((string) $dataTableStart, 'attr') ?>"
               data-empty="<?= esc(lang('Roles.empty'), 'attr') ?>"
               data-no-matches="<?= esc(lang('Gic.listNoMatches'), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col" data-field="name" data-record-link><?= esc(lang('Roles.name')) ?></th>
                    <th scope="col" data-field="status_name"><?= esc(lang('Roles.status')) ?></th>
                    <?php if ($showActions) : ?>
                        <th scope="col" data-field="actions"><?= esc(lang('Roles.actions')) ?></th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $role) : ?>
                    <tr>
                        <th scope="row">
                            <?php if ($role['viewUrl'] !== null) : ?>
                                <a href="<?= esc($role['viewUrl'], 'attr') ?>"><?= esc($role['name']) ?></a>
                            <?php else : ?>
                                <?= esc($role['name']) ?>
                            <?php endif ?>
                        </th>
                        <td><?= esc($role['status_name']) ?></td>
                        <?php if ($showActions) : ?>
                            <td><?= view('roles/_actions', ['editUrl' => $role['editUrl'], 'deleteUrl' => $role['deleteUrl']]) ?></td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div data-list-fallback>
        <?php if ($roles === []) : ?>
            <p class="mt-3"><?= esc(lang('Roles.empty')) ?></p>
        <?php else : ?>
            <?= $pagination ?>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
