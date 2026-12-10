<?php if (!empty($errors)) : ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <?php echo $errors; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<div class="card">
    <div class="card-header">
        <h4 class="mid-color-light page_title"><?php echo lang("TransportType.transport_type"); ?></h4>
    </div>
    <div class="card-body">
        <form action="<?php echo base_url("/transport_type/edit"); ?>" method="post">
            <input type="hidden" id="transport_type_id" name="transport_type_id" value="<?php echo $transport_type['transport_type_id']; ?>">
            <div class="form-group row mb-2">
                <label for="code" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('TransportType.code'); ?></label>
                <div class="col-md-6 col-xl-5 col-xxl-4">
                    <?php $old_code = old('code', $transport_type['code']); ?>
                    <input type="text" id="code" name="code" value="<?php echo $old_code; ?>" maxlength="50" class="form-control" />
                </div>
            </div>
            <div class="form-group row mb-2">
                <label for="name" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('TransportType.name'); ?></label>
                <div class="col-md-6 col-xl-5 col-xxl-4">
                    <?php $old_name = old('name', $transport_type['name']); ?>
                    <input type="text" id="name" name="name" value="<?php echo $old_name; ?>" maxlength="150" class="form-control" />
                </div>
            </div>
            <div class="form-group row mb-2">
                <label for="status" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.status'); ?></label>
                <div class="col-md-6 col-xl-5 col-xxl-4">
                    <?php echo status_select(old('status_id', $transport_type['status_id'])); ?>
                </div>
            </div>

            <div class="form-group row mb-2">
                <div class="col-md-4 col-xl-3 col-xxl-2"></div>
                <div class="col-md-6 col-xl-5 col-xxl-4">
                    <a href="<?php echo base_url("/transport_type/list"); ?>"><button type="button" class="btn btn-outline-secondary me-2"><?php echo lang('Application.action_cancel'); ?></button></a>
                    <button type="submit" class="btn btn-success"><?php echo lang('Application.action_save'); ?></button>
                </div>
            </div>
        </form>
    </div>
</div>
