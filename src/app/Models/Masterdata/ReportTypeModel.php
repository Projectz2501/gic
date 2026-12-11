<?php

namespace App\Models\Masterdata;

class ReportTypeModel extends TypeModel
{
    public const KEY = 'report_type_id';
    public const RESOURCE = 'MASTERDATA_REPORT_TYPE';
    public const TEXT_LENGTH = 45;

    protected $table = 'report_type';
    protected $primaryKey = self::KEY;
}
