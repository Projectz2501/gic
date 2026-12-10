<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc(lang('Users.add')) ?></a>
<?php endif ?>
<div data-datatable-list>
    <p class="alert alert-danger" role="alert" data-list-error hidden><?= esc(lang('Gic.listLoadFailed')) ?></p>
    <div class="table-responsive rounded border bg-white">
        <table class="table align-middle mb-0"
               data-datatable-url="<?= esc($dataTableUrl, 'attr') ?>"
               data-start="<?= esc((string) $dataTableStart, 'attr') ?>"
               data-empty="<?= esc(lang('Users.empty'), 'attr') ?>"
               data-no-matches="<?= esc(lang('Gic.listNoMatches'), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col" data-field="username" data-record-link><?= esc(lang('Gic.username')) ?></th>
                    <th scope="col" data-field="name"><?= esc(lang('Users.name')) ?></th>
                    <th scope="col" data-field="email"><?= esc(lang('Users.email')) ?></th>
                    <th scope="col" data-field="role_name"><?= esc(lang('Users.role')) ?></th>
                    <th scope="col" data-field="status_name"><?= esc(lang('Users.status')) ?></th>
                    <?php if ($showActions) : ?>
                        <th scope="col" data-field="actions"><?= esc(lang('Users.actions')) ?></th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user) : ?>
                    <tr>
                        <th scope="row">
                            <?php if ($user['viewUrl'] !== null) : ?>
                                <a href="<?= esc($user['viewUrl'], 'attr') ?>"><?= esc($user['username']) ?></a>
                            <?php else : ?>
                                <?= esc($user['username']) ?>
                            <?php endif ?>
                        </th>
                        <td><?= esc($user['name']) ?></td>
                        <td><?= esc($user['email']) ?></td>
                        <td><?= esc($user['role_name']) ?></td>
                        <td><?= esc($user['status_name']) ?></td>
                        <?php if ($showActions) : ?>
                            <td><?= view('users/actions', ['editUrl' => $user['editUrl'], 'deleteUrl' => $user['deleteUrl']]) ?></td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div data-list-fallback>
        <?php if ($users === []) : ?>
            <p class="mt-3"><?= esc(lang('Users.empty')) ?></p>
        <?php else : ?>
            <?= $pagination ?>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
