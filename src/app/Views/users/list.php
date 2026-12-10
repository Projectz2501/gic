<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<?php if ($users === []) : ?>
    <p><?= esc(lang('Users.empty')) ?></p>
<?php else : ?>
    <div class="table-responsive rounded border bg-white">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('Gic.username')) ?></th>
                    <th scope="col"><?= esc(lang('Users.name')) ?></th>
                    <th scope="col"><?= esc(lang('Users.email')) ?></th>
                    <th scope="col"><?= esc(lang('Users.role')) ?></th>
                    <th scope="col"><?= esc(lang('Users.status')) ?></th>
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
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
<?php endif ?>
<?= $this->endSection() ?>
