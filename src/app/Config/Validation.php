<?php

namespace Config;

use App\Models\UserModel;
use App\Validation\FormRules;
use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Validation\StrictRules\CreditCardRules;
use CodeIgniter\Validation\StrictRules\FileRules;
use CodeIgniter\Validation\StrictRules\FormatRules;
use CodeIgniter\Validation\StrictRules\Rules;

class Validation extends BaseConfig
{
    // --------------------------------------------------------------------
    // Setup
    // --------------------------------------------------------------------

    /**
     * Stores the classes that contain the
     * rules that are available.
     *
     * @var list<string>
     */
    public array $ruleSets = [
        Rules::class,
        FormatRules::class,
        FileRules::class,
        CreditCardRules::class,
        FormRules::class,
    ];

    /**
     * Specifies the views that are used to display the
     * errors.
     *
     * @var array<string, string>
     */
    public array $templates = [
        'list'   => 'CodeIgniter\Validation\Views\list',
        'single' => 'CodeIgniter\Validation\Views\single',
    ];

    // --------------------------------------------------------------------
    // Rules
    // --------------------------------------------------------------------

    private const ACCOUNT_ADD = [
        'name' => 'required|max_length[100]',
        'email' => 'required|valid_email|max_length[100]|is_unique[user.email]',
        'username' => 'required|' . UserModel::USERNAME_RULES . '|is_unique[user.username]',
        'password' => 'strong_password',
        'password_confirmation' => 'matches[password]',
    ];

    private const ACCOUNT_ERRORS = [
        'email' => ['is_unique' => 'That email is already in use.'],
        'username' => ['is_unique' => 'That username is already in use.'],
        'password' => [
            'strong_password' => FormRules::PASSWORD_REQUIREMENTS,
            'optional_password' => FormRules::PASSWORD_REQUIREMENTS,
        ],
        'password_confirmation' => ['matches' => 'The passwords do not match.'],
    ];

    public array $userAdd = self::ACCOUNT_ADD;
    public array $userAdd_errors = self::ACCOUNT_ERRORS;

    public array $userEdit = [
        'user_id' => 'required|is_natural_no_zero',
        'name' => 'required|max_length[100]',
        'email' => 'required|valid_email|max_length[100]|is_unique[user.email,user_id,{user_id}]',
        'username' => 'permit_empty|' . UserModel::USERNAME_RULES . '|is_unique[user.username,user_id,{user_id}]',
        'password' => 'optional_password',
        'password_confirmation' => 'matches[password]',
    ];
    public array $userEdit_errors = self::ACCOUNT_ERRORS;

    public array $userAssignRole = ['role_id' => 'role_selection'];
    public array $userAssignRole_errors = ['role_id' => ['role_selection' => 'Select a valid role.']];

    public array $roleAdd = [
        'name' => 'required|max_length[100]|is_unique[role.name]',
        'resources' => 'resource_selection',
    ];

    public array $roleEdit = [
        'role_id' => 'required|is_natural_no_zero',
        'name' => 'required|max_length[100]|is_unique[role.name,role_id,{role_id}]',
        'resources' => 'resource_selection',
    ];

    private const ROLE_ERRORS = [
        'name' => ['is_unique' => 'That role name is already in use.'],
        'resources' => ['resource_selection' => 'Select permissions from the resource list.'],
    ];
    public array $roleAdd_errors = self::ROLE_ERRORS;
    public array $roleEdit_errors = self::ROLE_ERRORS;

    public array $register = self::ACCOUNT_ADD;
    public array $register_errors = self::ACCOUNT_ERRORS;

    public array $login = [
        'identifier' => 'required|max_length[100]',
        'password' => 'login_password',
    ];
}
