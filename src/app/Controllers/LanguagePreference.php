<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\App;
use Config\Cookie;

class LanguagePreference extends BaseController
{
    public function select(): RedirectResponse
    {
        $locale = $this->request->getPost('locale');
        if ($this->request->getMethod() !== 'POST' || ! is_string($locale)
            || ! in_array($locale, config(App::class)->supportedLocales, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $response = redirect()->to($this->returnUrl(), 303)->withCookies();
        $response->setCookie([
            'name'     => App::LOCALE_COOKIE,
            'value'    => $locale,
            'expire'   => YEAR,
            'secure'   => $this->request->isSecure() || config(Cookie::class)->secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        return $response;
    }

    private function returnUrl(): string
    {
        $returnTo = $this->request->getPost('return_to');
        if (! is_string($returnTo) || preg_match('/[\x00-\x20\x7f]/', $returnTo) !== 0) {
            return url_to('content');
        }

        [$path, $query] = array_pad(explode('?', $returnTo, 2), 2, '');
        // Rebuild the destination from an application route, never from a client-supplied host.
        if (preg_match('#\A(?:[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*)?\z#D', $path) !== 1) {
            return url_to('content');
        }

        return site_url($path) . ($query === '' ? '' : '?' . $query);
    }
}
