<!-- Mensagem de aviso -->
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
        <div class="form-group row mb-2">
            <label for="code" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('TransportType.code'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="code" name="code" value="<?php echo $transport_type['code']; ?>" disabled class="form-control" />
            </div>
        </div>
        <div class="form-group row mb-2">
            <label for="name" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('TransportType.name'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="name" name="name" value="<?php echo $transport_type['name']; ?>" disabled class="form-control" />
            </div>
        </div>
        <div class="form-group row mb-2">
            <label for="created_at" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.created_at'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="created_at" name="created_at" value="<?php echo $transport_type['dmyt_created_at']; ?>" disabled class="form-control" />
            </div>
        </div>
        <div class="form-group row mb-2">
            <label for="created_by" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.created_by'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="created_by" name="created_by" value="<?php echo $transport_type['created_by_name']; ?>" disabled class="form-control" />
            </div>
        </div>

        <div class="form-group row mb-2">
            <label for="updated_at" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.updated_at'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="updated_at" name="updated_at" value="<?php echo $transport_type['dmyt_updated_at']; ?>" disabled class="form-control" />
            </div>
        </div>

        <div class="form-group row mb-2">
            <label for="updated_by" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.updated_by'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="updated_by" name="updated_by" value="<?php echo $transport_type['updated_by_name']; ?>" disabled class="form-control" />
            </div>
        </div>

        <div class="form-group row mb-2">
            <label for="status" class="col-md-4 col-xl-3 col-xxl-2 col-form-label"><?php echo lang('Application.status'); ?></label>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <input type="text" id="status" name="status" value="<?php echo $transport_type['status']; ?>" disabled class="form-control" />
            </div>
        </div>

        <div class="form-group row mb-2">
            <div class="col-md-4 col-xl-3 col-xxl-2"></div>
            <div class="col-md-6 col-xl-5 col-xxl-4">
                <a href="<?php echo base_url("/transport_type/list"); ?>"><button type="button" class="btn btn-outline-secondary me-2"><?php echo lang("Application.action_back"); ?></button></a>
            </div>
        </div>
    </div>
</div>
