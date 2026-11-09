<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm" style="max-width: 54rem">
    <div class="card-body p-3 p-md-4">
        <h1 class="h2 mb-4"><?= esc($pageTitle) ?></h1>
        <?php if ($errors !== []): ?>
            <div class="alert alert-warning" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form action="<?= esc(site_url($formPath), 'attr') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-4">
                <label class="form-label" for="role-name">Role name</label>
                <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                    id="role-name" name="name" value="<?= esc($name, 'attr') ?>" maxlength="100" required>
            </div>
            <div class="row g-3 mb-4">
                <?php foreach ($modules as $module => $resources): ?>
                    <div class="col-12 col-lg-6">
                        <fieldset class="border rounded p-3 h-100">
                            <legend class="fs-6 fw-semibold float-none w-auto px-2"><?= esc($module) ?></legend>
                            <?php foreach ($resources as $resource): ?>
                                <?php $id = 'resource-' . $resource['resource_id']; ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="<?= esc($id, 'attr') ?>"
                                        name="resources[]" value="<?= esc($resource['resource_id'], 'attr') ?>"
                                        <?= in_array((int) $resource['resource_id'], $selected, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="<?= esc($id, 'attr') ?>">
                                        <code><?= esc($resource['code']) ?></code>
                                        <span class="d-block small text-secondary"><?= esc($resource['description']) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary">Save role</button>
            <a class="btn btn-outline-secondary"
                href="<?= esc(can_access(\App\Models\ResourceModel::ROLE_VIEW) ? site_url('roles') : site_url(), 'attr') ?>">Cancel</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
