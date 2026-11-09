<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h2 mb-0">Roles</h1>
    <?php if ($canAdd): ?>
        <a class="btn btn-primary" href="<?= esc(site_url('roles/new'), 'attr') ?>">Create role</a>
    <?php endif; ?>
</div>
<?php if ($notice !== null): ?>
    <div class="alert alert-success" role="status"><?= esc($notice) ?></div>
<?php endif; ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" aria-label="Roles">
            <thead class="table-light">
                <tr>
                    <th scope="col">Role name</th>
                    <th scope="col">Resources</th>
                    <?php if ($canEdit): ?>
                        <th scope="col">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $role): ?>
                    <tr>
                        <th scope="row"><?= esc($role['name']) ?></th>
                        <td>
                            <?php foreach ($grants[$role['role_id']] ?? [] as $id): ?>
                                <code class="d-inline-block me-2"><?= esc($resources[$id]) ?></code>
                            <?php endforeach; ?>
                            <?php if (empty($grants[$role['role_id']])): ?>
                                <span class="text-secondary">No resources</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($canEdit): ?>
                            <td>
                                <?php if ($role['name'] === \App\Models\RoleModel::ADMINISTRATOR): ?>
                                    <span class="text-secondary">Built-in role</span>
                                <?php elseif (role_within_scope($role['role_id'], $grants)): ?>
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="<?= esc(site_url('roles/' . $role['role_id'] . '/edit'), 'attr') ?>">Edit</a>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
