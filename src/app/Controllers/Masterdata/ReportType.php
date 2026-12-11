<?php

namespace App\Controllers\Masterdata;

use App\Models\Masterdata\ReportTypeModel;

class ReportType extends TypeController
{
    protected const MODEL = ReportTypeModel::class;
    protected const RESOURCE = ReportTypeModel::RESOURCE;
    protected const ROUTES = 'masterdata-report-type';
    protected const VIEWS = 'masterdata/report_type';
    protected const LANGUAGE = 'ReportType';
    protected const VALIDATION = 'reportTypeForm';
}
