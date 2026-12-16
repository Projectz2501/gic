<?php

namespace App\Controllers\Traits;

use App\Libraries\ContentPayload;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\ContentPayload as PayloadConfig;
use InvalidArgumentException;

trait ContentActions
{
    private function actorId(): int
    {
        return session()->get(self::AUTH_USER_ID);
    }

    private function inArchive(): bool
    {
        return str_starts_with(service('router')->getMatchedRouteOptions()['as'] ?? '', 'archive-');
    }

    private function contentResource(string $action): string
    {
        return ($this->inArchive() ? 'ARCHIVE_' : 'CONTENT_') . $action;
    }

    private function contentRoute(string $action): string
    {
        return ($this->inArchive() ? 'archive-' : 'content-') . $action;
    }

    private function ownerId(string $resource): ?int
    {
        return str_starts_with($resource, 'ARCHIVE_') || $this->hasAdministratorResource($resource)
            ? null : $this->actorId();
    }

    private function canAccessRecord(string $resource, int $createdBy): bool
    {
        return $this->hasGrantedResource($resource)
            && ($createdBy === $this->actorId() || $this->ownerId($resource) === null);
    }

    private function routeId(string $id): int
    {
        $key = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($key === false) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $key;
    }

    private function denyUnlessAllowed(string $resource): ?ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        return $this->hasGrantedResource($resource)
            ? null
            : $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
    }

    private function deniedJson(): ResponseInterface
    {
        $status = is_int(session()->get(self::AUTH_USER_ID)) ? 403 : 401;

        return $this->response->noCache()->setStatusCode($status)->setJSON(['error' => lang('Gic.accessDenied')]);
    }

    private function postedText(string $field): string
    {
        $value = $this->request->getPost($field);

        return is_string($value) ? $value : '';
    }

    private function oldText(string $field, string $default = ''): string
    {
        $value = old($field, $default, false);

        return is_string($value) ? $value : $default;
    }

    private function preparePayload(string $typeCode, string $text, bool $required): ?array
    {
        try {
            return ContentPayload::prepare($typeCode, $text, $this->request->getFile('media'), $required);
        } catch (InvalidArgumentException $exception) {
            $field = $typeCode === 'TEXT' ? 'text' : 'media';
            $this->validator->setError($field, lang('Content.' . $exception->getMessage()));

            return null;
        }
    }

    private function formFailure(string $formUrl, array $values, string $message = 'checkFields'): RedirectResponse
    {
        $values['name'] = mb_substr($values['name'], 0, 150);
        $values['text'] = mb_strcut($values['text'], 0, PayloadConfig::MAX_UPLOAD_KIB * 1024);
        if (isset($values['content_type_id'])) {
            $values['content_type_id'] = substr($values['content_type_id'], 0, 10);
        }

        service('superglobals')->setPostArray($values);
        $this->request->setGlobal('post', $values);

        return redirect()->to($formUrl, 303)
            ->withInput()
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => lang('Content.' . $key)];
    }
}
