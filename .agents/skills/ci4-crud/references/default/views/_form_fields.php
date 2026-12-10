<div class="row mb-3">
    <label class="col-md-4 col-xl-3 col-form-label" for="crud-field"><?= esc($fieldLabel) ?></label>
    <div class="col-md-8 col-xl-6">
        <input id="crud-field" name="<?= esc($fieldName, 'attr') ?>"
               class="form-control<?= isset($errors[$fieldName]) ? ' is-invalid' : '' ?>"
               value="<?= esc($fieldValue, 'attr') ?>" maxlength="<?= esc($fieldLength, 'attr') ?>" required>
    </div>
</div>
