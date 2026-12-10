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
    <div class="mb-3">
        <label class="form-label" for="role-name"><?= esc(lang('Roles.name')) ?></label>
        <input id="role-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
               value="<?= esc($form_values['name'], 'attr') ?>" maxlength="100" required<?= $protected ? ' readonly' : '' ?>>
    </div>
    <div class="mb-3">
        <label class="form-label" for="role-status"><?= esc(lang('Roles.status')) ?></label>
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
</section>
<section id="role-resources-pane" role="tabpanel" aria-labelledby="role-resources-tab" tabindex="0">
    <?= view('roles/_resources', ['groups' => $groups, 'selectable' => true]) ?>
</section>
<div class="d-flex flex-wrap gap-2 mt-3">
    <button class="btn btn-primary" type="submit"><?= esc(lang('Roles.save')) ?></button>
    <a class="btn btn-outline-secondary" href="<?= esc($backUrl, 'attr') ?>"><?= esc(lang('Roles.back')) ?></a>
</div>
