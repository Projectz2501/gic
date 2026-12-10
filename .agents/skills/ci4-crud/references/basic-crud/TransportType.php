<?php

namespace App\Models;

use App\Models\Traits\Datatables;

class TransportType extends ExtendedModelWithStatus
{
    use Datatables;
    protected $DBGroup          = 'default';
    protected $table            = 'transport_type';
    protected $primaryKey       = 'transport_type_id';
    protected $useAutoIncrement = true;
    protected $insertID         = 0;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = false;
    protected $allowedFields    = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    // protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['before_insert_callback'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = ['before_update_callback'];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    // get total number of records
    public function get_total_records($options = [])
    {
        return $this->custom_query($options)->countAllResults();
    }

    // get one record
    public function get_one($options = [])
    {
        if (!empty($options) || !empty($this->getCompiledQBWhere())) return $this->custom_query($options)->first();
    }

    // get many records
    public function get_many($options = [])
    {
        $limit = 0;
        $offset = 0;
        if (isset($options['_limit'])) {
            $limit = $options['_limit'];
            if (isset($options['_offset'])) {
                $offset = $options['_offset'];
            }
        }
        return $this->custom_query($options)->findAll($limit, $offset);
    }

    // common query used for basic select
    protected function custom_query($options = [])
    {
        // prepare query
        $query = $this->select("
				transport_type.transport_type_id,
                transport_type.code,
                transport_type.name,
				transport_type.created_by,
				cb.username as created_by_name,
                transport_type.created_at,
				DATE_FORMAT(transport_type.created_at, '%d-%m-%Y %T') AS dmyt_created_at,
                transport_type.updated_by,
				ub.username as updated_by_name,
				transport_type.updated_at,
				DATE_FORMAT(transport_type.updated_at, '%d-%m-%Y %T') AS dmyt_updated_at,
				transport_type.status_id,
				status.name as status,
				status.code as status_code")
            ->join('user cb', 'cb.user_id = transport_type.created_by', 'left')
            ->join('user ub', 'ub.user_id = transport_type.updated_by', 'left')
            ->join('status', 'status.status_id = transport_type.status_id', 'left');

        // orderby field map
        $order_field_map = [
            'transport_type_id'     => 'transport_type.transport_type_id',
            'name'                  => 'transport_type.name',
            'code'                  => 'transport_type.code',
            'status'                => 'status.name',
        ];

        // search field map
        $search_field_map = [
            'transport_type_id'     => 'transport_type.transport_type_id',
            'name'                  => 'transport_type.name',
            'code'                  => 'transport_type.code',
            'status'                => 'status.name',
        ];

        // orderby
        $this->order_by($query, $order_field_map, $options);
        // search
        $this->search_by($query, $search_field_map, $options);

        // show delete status
        if (!empty($options['_deleted'])) {
            unset($options['_deleted']);
        } else {
            $query->whereNotIn('transport_type.status_id', [3]);
        }

        // choose options
        if (!empty($options)) {
            // normal where clause
            if (!is_array($options)) {
                $query->where('transport_type.transport_type_id', $options);
            } else {
                // clear custom filters
                foreach ($options as $opkey => $opval) {
                    if (strpos($opkey, '_') === 0) {
                        unset($options[$opkey]);
                    }
                }
                $query->where($options);
            }
        }

        return $query;
    }
}
