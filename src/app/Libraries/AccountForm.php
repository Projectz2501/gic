<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

class AccountForm
{
    public static function input(IncomingRequest $request): array
    {
        $account = [];
        foreach (['name', 'email', 'username'] as $field) {
            $value = $request->getPost($field);
            $account[$field] = is_string($value) ? $value : '';
        }

        return $account;
    }

    public static function normalize(array $account): array
    {
        $account = array_map('trim', $account);
        $account['email'] = strtolower($account['email']);
        $account['username'] = strtolower($account['username']);

        return $account;
    }
}
