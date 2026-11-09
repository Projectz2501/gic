<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

use App\Models\ResourceModel;
use CodeIgniter\HTTP\RedirectResponse;

function can_access(string ...$resourceCodes): bool
{
    $roleId = session()->get('role_id');
    if ($roleId === null || $resourceCodes === []) {
        return false;
    }

    return model(ResourceModel::class)
        ->join('role_resource', 'role_resource.resource_id = resource.resource_id')
        ->where('role_resource.role_id', $roleId)
        ->whereIn('resource.code', $resourceCodes)
        ->countAllResults() > 0;
}

function permission_denied(): RedirectResponse
{
    return redirect()->to(site_url('permission-denied'));
}

function role_within_scope(?int $roleId, array $grants): bool
{
    return array_diff($grants[$roleId] ?? [], $grants[session()->get('role_id')] ?? []) === [];
}
