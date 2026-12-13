<?php

namespace Config;

use App\Models\Masterdata\ContentTypeModel;
use App\Models\Masterdata\ReportTypeModel;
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

    public array $signIn = [
        'username' => [
            'label' => 'Gic.username',
            'rules' => 'required|max_length[45]',
        ],
        'password' => [
            'label' => 'Gic.password',
            'rules' => 'required|max_length[' . User::PASSWORD_MAX_LENGTH . ']',
        ],
    ];

    private const USER_FIELDS = [
        'username'  => ['label' => 'Gic.username', 'rules' => 'required|max_length[45]'],
        'name'      => ['label' => 'Users.name', 'rules' => 'required|max_length[100]'],
        'email'     => ['label' => 'Users.email', 'rules' => 'required|valid_email|max_length[100]'],
        'role_id'   => ['label' => 'Users.role', 'rules' => 'required|is_natural_no_zero|max_length[10]'],
        'status_id' => ['label' => 'Users.status', 'rules' => 'required|is_natural_no_zero|max_length[10]'],
    ];

    private const NEW_PASSWORD_RULES = 'min_length[' . User::PASSWORD_MIN_LENGTH . ']'
        . '|max_length[' . User::PASSWORD_MAX_LENGTH . ']';

    public array $usersAdd = self::USER_FIELDS + [
        'password' => ['label' => 'Gic.password', 'rules' => 'required|' . self::NEW_PASSWORD_RULES],
    ];

    public array $usersEdit = self::USER_FIELDS + [
        'password' => ['label' => 'Gic.password', 'rules' => 'permit_empty|' . self::NEW_PASSWORD_RULES],
    ];

    public array $contentForm = [
        'name'            => ['label' => 'Content.name', 'rules' => 'required|max_length[150]'],
        'content_type_id' => ['label' => 'Content.type', 'rules' => 'required|is_natural_no_zero|max_length[10]'],
    ];

    public array $readerReport = [
        'description' => ['label' => 'Moderation.reason', 'rules' => 'required|max_length[255]'],
    ];

    public array $versionRejection = [
        'decision'       => ['label' => 'Moderation.decision', 'rules' => 'required|in_list[reject]'],
        'report_type_id' => ['label' => 'Moderation.reportType', 'rules' => 'required|is_natural_no_zero|max_length[10]'],
        'description'    => ['label' => 'Moderation.reason', 'rules' => 'required|max_length[255]'],
    ];

    public array $articleForm = [
        'title'        => ['label' => 'Article.titleField', 'rules' => 'required|max_length[150]'],
        'composition'  => ['label' => 'Article.contents', 'rules' => 'required'],
    ];

    public array $contentVersionForm = [
        'name' => ['label' => 'ContentVersion.name', 'rules' => 'required|max_length[150]'],
    ];

    private const TYPE_STATUS = [
        'label' => 'Masterdata.status',
        'rules' => 'required|is_natural_no_zero|max_length[10]',
    ];

    public array $contentTypeForm = [
        'code'      => ['label' => 'Masterdata.code', 'rules' => 'required|max_length[' . ContentTypeModel::TEXT_LENGTH . ']'],
        'name'      => ['label' => 'Masterdata.name', 'rules' => 'required|max_length[' . ContentTypeModel::TEXT_LENGTH . ']'],
        'status_id' => self::TYPE_STATUS,
    ];

    public array $reportTypeForm = [
        'code'      => ['label' => 'Masterdata.code', 'rules' => 'required|max_length[' . ReportTypeModel::TEXT_LENGTH . ']'],
        'name'      => ['label' => 'Masterdata.name', 'rules' => 'required|max_length[' . ReportTypeModel::TEXT_LENGTH . ']'],
        'status_id' => self::TYPE_STATUS,
    ];

    public array $rolesForm = [
        'name'      => ['label' => 'Roles.name', 'rules' => 'required|max_length[100]'],
        'status_id' => ['label' => 'Roles.status', 'rules' => 'required|is_natural_no_zero|max_length[10]'],
    ];
}
