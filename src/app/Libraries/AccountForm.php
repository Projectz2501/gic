<?php

namespace App\Libraries;

use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;

class AccountForm
{
    public const PASSWORD_REQUIREMENTS =
        'Use at least 8 characters with an uppercase letter, a number and a special character. The maximum is 72 bytes.';

    public static function details(IncomingRequest $request): array
    {
        $account = [];
        foreach (['name', 'email', 'username'] as $field) {
            $value = $request->getPost($field);
            $account[$field] = is_string($value) ? trim($value) : '';
        }
        $account['email'] = strtolower($account['email']);
        $account['username'] = strtolower($account['username']);

        return $account;
    }

    public static function errors(
        array $account,
        #[\SensitiveParameter] mixed $password,
        #[\SensitiveParameter] mixed $confirmation,
        ?int $userId = null
    ): array {
        $ignore = $userId === null ? '' : ',user_id,' . $userId;
        $rules = model(UserModel::class)->getValidationRules(['only' => array_keys($account)]);
        $rules['email'] .= '|is_unique[user.email' . $ignore . ']';
        $rules['username'] = ($userId === null ? 'required|' : 'permit_empty|')
            . UserModel::USERNAME_RULES . '|is_unique[user.username' . $ignore . ']';

        $validation = service('validation')->setRules($rules, [
            'email' => ['is_unique' => 'That email is already in use.'],
            'username' => ['is_unique' => 'That username is already in use.'],
        ]);
        $validation->run($account);
        $errors = $validation->getErrors();

        if ($userId !== null && ($password === null || $password === '') && ($confirmation === null || $confirmation === '')) {
            return $errors;
        }
        if (! is_string($password) || strlen($password) > 72 || str_contains($password, "\0")
            || preg_match('/\A(?=.*\p{Lu})(?=.*\p{Nd})(?=.*[\p{P}\p{S}]).{8,}\z/us', $password) !== 1
        ) {
            $errors['password'] = self::PASSWORD_REQUIREMENTS;
        }
        if (! is_string($confirmation) || $confirmation !== $password) {
            $errors['password_confirmation'] = 'The passwords do not match.';
        }

        return $errors;
    }
}
