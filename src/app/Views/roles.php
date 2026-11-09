<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<h1 class="h2 mb-3">Roles</h1>
<p class="text-secondary mb-4">Choose the resources each role can access, then assign the role on the Users page.</p>
<?php if ($notice !== null): ?>
    <div class="alert alert-success" role="status"><?= esc($notice) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div class="alert alert-warning" role="alert"><?= esc($error) ?></div>
<?php endif; ?>
<div class="row g-3">
    <?php foreach (array_merge([['role_id' => null, 'name' => '']], $roles) as $role): ?>
        <?php
        $roleId = $role['role_id'];
        $formId = $roleId ?? 'new';
        $locked = $role['name'] === \App\Models\RoleModel::ADMINISTRATOR;
        $selected = $assignments[$roleId] ?? [];
        ?>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5"><?= esc($roleId === null ? 'Create a role' : $role['name']) ?></h2>
                    <form action="<?= esc(site_url($roleId === null ? 'roles' : 'roles/' . $roleId), 'attr') ?>" method="post">
                        <?= csrf_field() ?>
                        <label class="form-label" for="role-name-<?= esc($formId, 'attr') ?>">Role name</label>
                        <input class="form-control mb-3" id="role-name-<?= esc($formId, 'attr') ?>" name="name"
                            value="<?= esc($role['name'], 'attr') ?>" maxlength="100" <?= $locked ? 'disabled' : 'required' ?>>
                        <fieldset <?= $locked ? 'disabled' : '' ?>>
                            <legend class="fs-6 fw-semibold">Resources</legend>
                            <?php foreach ($resources as $resource): ?>
                                <?php $checkboxId = 'role-' . $formId . '-resource-' . $resource['resource_id']; ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="<?= esc($checkboxId, 'attr') ?>"
                                        name="resources[]" value="<?= esc($resource['resource_id'], 'attr') ?>"
                                        <?= in_array((int) $resource['resource_id'], $selected, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="<?= esc($checkboxId, 'attr') ?>">
                                        <code><?= esc($resource['code']) ?></code>
                                        <span class="d-block small text-secondary"><?= esc($resource['description']) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                        <?php if ($locked): ?>
                            <p class="small text-secondary mb-0 mt-3">Built-in role</p>
                        <?php else: ?>
                            <button type="submit" class="btn btn-primary mt-3">
                                <?= $roleId === null ? 'Create role' : 'Save role' ?>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
