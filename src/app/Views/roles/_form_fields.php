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
    <?= view('roles/_resources', ['groups' => $groups, 'selectable' => true]) ?>
</section>
