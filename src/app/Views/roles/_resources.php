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
                            <?php if ($selectable) : ?>
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="resource_ids[]"
                                           value="<?= esc((string) $resource['resource_id'], 'attr') ?>"
                                           <?= $resource['checked'] ? 'checked' : '' ?><?= $resource['disabled'] ? ' disabled' : '' ?>>
                                    <?= esc($resource['name']) ?>
                                    <code class="ms-1"><?= esc($resource['code']) ?></code>
                                    <?php if ($resource['checked'] && $resource['required_for_administrator'] && $resource['disabled'] && $resource['availability'] === null) : ?>
                                        <small class="ms-1 text-body-secondary"><?= esc(lang('Roles.requiredResource')) ?></small>
                                    <?php endif ?>
                                </label>
                            <?php else : ?>
                                <?= esc($resource['name']) ?>
                                <code class="ms-1"><?= esc($resource['code']) ?></code>
                            <?php endif ?>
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
