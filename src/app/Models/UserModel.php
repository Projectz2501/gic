<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'user';
    protected $primaryKey = 'user_id';
    protected $allowedFields = ['name', 'email', 'username', 'password', 'created_by', 'updated_by'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'email' => 'required|valid_email|max_length[100]',
        'username' => 'permit_empty|alpha_dash|max_length[100]',
        'password' => 'required|max_length[255]',
    ];
}
