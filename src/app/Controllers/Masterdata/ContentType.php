<?php

namespace App\Controllers\Masterdata;

use App\Models\Masterdata\ContentTypeModel;

class ContentType extends TypeController
{
    protected const MODEL = ContentTypeModel::class;
    protected const RESOURCE = ContentTypeModel::RESOURCE;
    protected const ROUTES = 'masterdata-content-type';
    protected const VIEWS = 'masterdata/content_type';
    protected const LANGUAGE = 'ContentType';
    protected const VALIDATION = 'contentTypeForm';
}
