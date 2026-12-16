<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Administration extends BaseConfig
{
    public const ROLE_NAME = 'ADMINISTRATOR';
    public const WRITE_LOCK_PREFIX = 'gic-admin-write-';

    public const RESOURCES = [
        'USER' => [
            'USER_LIST'   => 'List users',
            'USER_VIEW'   => 'View users',
            'USER_ADD'    => 'Add users',
            'USER_EDIT'   => 'Edit users',
            'USER_DELETE' => 'Delete users',
        ],
        'ROLE' => [
            'ROLE_LIST'   => 'List roles',
            'ROLE_VIEW'   => 'View roles',
            'ROLE_ADD'    => 'Add roles',
            'ROLE_EDIT'   => 'Edit roles',
            'ROLE_DELETE' => 'Delete roles',
        ],
        'CONTENT' => [
            'CONTENT_ACCESS_ALL'   => 'Access content from all authors',
            'CONTENT_LIST'         => 'List content',
            'CONTENT_VIEW'         => 'View content',
            'CONTENT_ADD'          => 'Add content',
            'CONTENT_EDIT'         => 'Edit content',
            'CONTENT_VERSION_LIST' => 'List content versions',
            'CONTENT_VERSION_VIEW' => 'View content versions',
            'CONTENT_VERSION_ADD'  => 'Add content versions',
            'CONTENT_VERSION_EDIT' => 'Create content revisions',
        ],
        'ARTICLE' => [
            'ARTICLE_LIST' => 'List articles',
            'ARTICLE_VIEW' => 'View articles',
            'ARTICLE_ADD'  => 'Add articles',
            'ARTICLE_EDIT' => 'Edit articles',
        ],
        'REVIEW' => [
            'REVIEW_CONTENT'  => 'Review submitted content versions',
            'REVIEW_ARTICLES' => 'Review submitted articles',
        ],
        'REPORT' => [
            'REPORT_CONTENT'  => 'Review reported content versions',
            'REPORT_ARTICLES' => 'Review reported articles',
        ],
        'MASTERDATA' => [
            'MASTERDATA_CONTENT_TYPE_LIST'   => 'List content types',
            'MASTERDATA_CONTENT_TYPE_VIEW'   => 'View content types',
            'MASTERDATA_CONTENT_TYPE_ADD'    => 'Add content types',
            'MASTERDATA_CONTENT_TYPE_EDIT'   => 'Edit content types',
            'MASTERDATA_CONTENT_TYPE_DELETE' => 'Archive content types',
            'MASTERDATA_REPORT_TYPE_LIST'    => 'List report types',
            'MASTERDATA_REPORT_TYPE_VIEW'    => 'View report types',
            'MASTERDATA_REPORT_TYPE_ADD'     => 'Add report types',
            'MASTERDATA_REPORT_TYPE_EDIT'    => 'Edit report types',
            'MASTERDATA_REPORT_TYPE_DELETE'  => 'Archive report types',
        ],
    ];
}
