<?php

namespace App\Validation;

use App\Models\ResourceModel;
use App\Models\RoleModel;

class FormRules
{
    public const PASSWORD_REQUIREMENTS =
        'Use at least 8 characters with an uppercase letter, a number and a special character. The maximum is 72 bytes.';

    public function login_password(#[\SensitiveParameter] mixed $value): bool
    {
        return is_string($value) && $value !== '' && strlen($value) <= 72 && ! str_contains($value, "\0");
    }

    public function strong_password(#[\SensitiveParameter] mixed $value): bool
    {
        return $this->login_password($value)
            && preg_match('/\A(?=.*\p{Lu})(?=.*\p{Nd})(?=.*[\p{P}\p{S}]).{8,}\z/us', $value) === 1;
    }

    public function optional_password(#[\SensitiveParameter] mixed $value): bool
    {
        return $value === '' || $this->strong_password($value);
    }

    public function role_selection(mixed $value): bool
    {
        if ($value === '') {
            return true;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id !== false && model(RoleModel::class)->find($id) !== null;
    }

    public function resource_selection(mixed $value): bool
    {
        if (! is_array($value)) {
            return false;
        }
        foreach ($value as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                return false;
            }
        }

        $available = model(ResourceModel::class)->findColumn('resource_id') ?? [];

        return array_diff($value, $available) === [];
    }
}
