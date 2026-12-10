<?= $this->extend('gic/layout') ?>

<?= $this->section('content') ?>
<form class="card gic-crud-card" action="<?= esc($formUrl, 'attr') ?>" method="post">
    <div class="card-header">
        <h1><?= esc($title) ?></h1>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <?php if ($errors !== []) : ?>
            <ul class="alert alert-danger ps-4" role="alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <div class="nav nav-tabs mb-3" role="tablist" aria-label="<?= esc(lang('Roles.view'), 'attr') ?>"
             data-role-tabs data-first-tab="<?= esc($firstTab, 'attr') ?>">
            <button class="nav-link" id="role-details-tab" type="button" role="tab"
                    aria-controls="role-details-pane" aria-selected="true"><?= esc(lang('Roles.details')) ?></button>
            <button class="nav-link" id="role-resources-tab" type="button" role="tab"
                    aria-controls="role-resources-pane" aria-selected="false"><?= esc(lang('Roles.resources')) ?></button>
        </div>

        <section id="role-details-pane" role="tabpanel" aria-labelledby="role-details-tab" tabindex="0">
            <?php if ($protected) : ?>
                <p class="form-text"><?= esc(lang('Roles.protectedRole')) ?></p>
            <?php endif ?>
            <div class="row mb-3">
                <label class="col-md-4 col-xl-3 col-form-label" for="role-name"><?= esc(lang('Roles.name')) ?></label>
                <div class="col-md-8 col-xl-6">
                    <input id="role-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                           value="<?= esc($form_values['name'], 'attr') ?>" maxlength="100" required<?= $protected ? ' readonly' : '' ?>>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-md-4 col-xl-3 col-form-label" for="role-status"><?= esc(lang('Roles.status')) ?></label>
                <div class="col-md-8 col-xl-6">
                    <?php if ($protected) : ?>
                        <input type="hidden" name="status_id" value="<?= esc($form_values['status_id'], 'attr') ?>">
                    <?php endif ?>
                    <select id="role-status" name="status_id" class="form-select<?= isset($errors['status_id']) ? ' is-invalid' : '' ?>"
                            <?= $protected ? 'disabled' : 'required' ?>>
                        <?php foreach ($statuses as $id => $label) : ?>
                            <option value="<?= esc((string) $id, 'attr') ?>"<?= $form_values['status_id'] === (string) $id ? ' selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            </div>
        </section>
        <section id="role-resources-pane" role="tabpanel" aria-labelledby="role-resources-tab" tabindex="0">
            <?php if ($groups === []) : ?>
                <p class="text-body-secondary"><?= esc(lang('Roles.noResources')) ?></p>
            <?php else : ?>
                <ul class="list-group">
                    <?php foreach ($groups as $module => $resources) : ?>
                        <li class="list-group-item">
                            <h3 class="h6 mb-2"><?= esc($module) ?></h3>
                            <ul class="list-unstyled mb-0 ps-3">
                                <?php foreach ($resources as $resource) : ?>
                                    <li class="mb-2">
                                        <label class="form-check">
                                            <input class="form-check-input" type="checkbox" name="resource_ids[]"
                                                   value="<?= esc((string) $resource['resource_id'], 'attr') ?>"
                                                   <?= $resource['checked'] ? 'checked' : '' ?><?= $resource['disabled'] ? ' disabled' : '' ?>>
                                            <?= esc($resource['name']) ?>
                                            <code class="ms-1"><?= esc($resource['code']) ?></code>
                                            <?php if ($resource['checked'] && $resource['required_for_administrator']
                                                && $resource['disabled'] && $resource['availability'] === null) : ?>
                                                <small class="ms-1 text-body-secondary"><?= esc(lang('Roles.requiredResource')) ?></small>
                                            <?php endif ?>
                                        </label>
                                        <?php if ($resource['availability'] !== null) : ?>
                                            <small class="ms-1 text-body-secondary"><?= esc($resource['availability']) ?></small>
                                        <?php endif ?>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
        <div class="row mt-3">
            <div class="offset-md-4 offset-xl-3 col-md-auto d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Gic.cancel')) ?></a>
                <button class="btn btn-success" type="submit"><?= esc($saveLabel) ?></button>
            </div>
        </div>
    </div>
</form>
<script defer src="<?= esc($tabsScript, 'attr') ?>"></script>
<?= $this->endSection() ?>
