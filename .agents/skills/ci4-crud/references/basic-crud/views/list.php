<!-- MESSAGE -->
<?php if (!empty($message["message"])) : ?>
    <div class="alert alert-dismissible fade show <?php echo (isset($message["class"]) ? $message["class"] : ""); ?>" role="alert">
        <?php if (!empty($message["icon"])): ?>
            <i class="<?php echo $message["icon"]; ?>"></i>
        <?php endif; ?>
        <?php echo $message["message"]; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?php echo lang('Application.action_close') ?>"></button>
    </div>
<?php endif; ?>

<?= view('app/add_button', ['module' => 'transport_type']) ?>
<!-- DATATABLE -->
<table id="transport_typeList" class="table table-bordered mt-3" style="width:100%">
    <thead class="bg-mid-color-dark mid-white">
        <tr>
            <th class="col-1"><?php echo lang('TransportType.transport_type_id'); ?></th>
            <th class="col-1"><?php echo lang('TransportType.code'); ?></th>
            <th class="col-1"><?php echo lang('TransportType.name'); ?></th>
            <th class="col-1"><?php echo lang('Application.status'); ?></th>
            <th class="col-1"><?php echo lang('Application.actions'); ?></th>
        </tr>
    </thead>
    <tbody class="mid-color-dark">
    </tbody>
</table>
<!-- DATATABLE JAVASCRIPT-->
<script>
    $(document).ready(function() {
        $.fn.dataTable.CriteriaData = {
            3: <?php echo $statues_js; ?>,
        };
        $('#transport_typeList').DataTable({
            "ajax": {
                "url": "/transport_type/ajax_list",
                "type": "POST"
            },
            "oLanguage": {
                sUrl: "/assets/js/datatables/<?php echo get_language(); ?>.json",
            },
            "columns": [{
                    data: "transport_type_id",
                    className: "text-center align-middle"
                },
                {
                    data: "code",
                    className: "text-center align-middle"
                },
                {
                    data: "name",
                    className: "text-center align-middle"
                },
                {
                    data: "status",
                    className: "text-center d-none d-md-table-cell align-middle",
                    type: "string"
                },
                {
                    data: "actions",
                    className: "text-center align-middle",
                    searchable: false,
                    orderable: false
                }
            ],
        });
    });
</script>
<?= view('app/delete_modal') ?>
