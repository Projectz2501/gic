<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h2 mb-0">Users</h1>
    <?php if ($canAdd): ?>
        <a class="btn btn-primary" href="<?= esc(site_url('users/new'), 'attr') ?>">Create user</a>
    <?php endif; ?>
</div>
<?php if ($notice !== null): ?>
    <div class="alert alert-success" role="status"><?= esc($notice) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div class="alert alert-warning" role="alert"><?= esc($error) ?></div>
<?php endif; ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" aria-label="Registered users">
            <thead class="table-light">
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Full name</th>
                    <th scope="col">Username</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Created by</th>
                    <th scope="col">Created at</th>
                    <th scope="col">Updated by</th>
                    <th scope="col">Updated at</th>
                    <?php if ($canEdit || $canDelete): ?>
                        <th scope="col">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $inScope = role_within_scope($user['role_id'], $grants);
                    $isCurrentUser = (int) $user['user_id'] === $currentUserId;
                    $selectedRole = $roleInput !== null && (int) $user['user_id'] === $roleInput['user_id']
                        ? $roleInput['role_id'] : $user['role_id'];
                    ?>
                    <tr>
                        <td><?= esc($user['user_id']) ?></td>
                        <th scope="row"><?= esc($user['name']) ?></th>
                        <td><?= esc($user['username'] ?? '—') ?></td>
                        <td><?= esc($user['email']) ?></td>
                        <td>
                            <?php if ($canAssign && $inScope && ! $isCurrentUser): ?>
                                <form class="d-flex gap-2" method="post"
                                    action="<?= esc(site_url('users/' . $user['user_id'] . '/role'), 'attr') ?>">
                                    <?= csrf_field() ?>
                                    <select class="form-select form-select-sm w-auto" name="role_id"
                                        aria-label="<?= esc('Role for ' . $user['name'], 'attr') ?>">
                                        <option value="">No role</option>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= esc($role['role_id'], 'attr') ?>"
                                                <?= (int) $role['role_id'] === (int) $selectedRole ? 'selected' : '' ?>>
                                                <?= esc($role['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                </form>
                            <?php else: ?>
                                <?= esc($user['role_name'] ?? 'No role') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($user['created_by'] ?? '—') ?></td>
                        <td class="text-nowrap"><?= esc($user['created_at']) ?></td>
                        <td><?= esc($user['updated_by'] ?? '—') ?></td>
                        <td class="text-nowrap"><?= esc($user['updated_at']) ?></td>
                        <?php if ($canEdit || $canDelete): ?>
                            <td>
                                <div class="d-flex gap-2">
                                    <?php if ($canEdit && $inScope): ?>
                                        <a class="btn btn-sm btn-outline-primary"
                                            href="<?= esc(site_url('users/' . $user['user_id'] . '/edit'), 'attr') ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete && $inScope && ! $isCurrentUser): ?>
                                        <form method="post" onsubmit="return confirm('Delete this user?')"
                                            action="<?= esc(site_url('users/' . $user['user_id'] . '/delete'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
