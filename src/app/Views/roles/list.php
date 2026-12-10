<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($addUrl !== null) : ?>
    <a class="btn btn-primary mb-3" href="<?= esc($addUrl, 'attr') ?>"><?= esc(lang('Roles.add')) ?></a>
<?php endif ?>
<?php if ($roles === []) : ?>
    <p><?= esc(lang('Roles.empty')) ?></p>
<?php else : ?>
    <div class="table-responsive rounded border bg-white">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('Roles.name')) ?></th>
                    <th scope="col"><?= esc(lang('Roles.status')) ?></th>
                    <?php if ($showActions) : ?>
                        <th scope="col"><?= esc(lang('Roles.actions')) ?></th>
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
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
