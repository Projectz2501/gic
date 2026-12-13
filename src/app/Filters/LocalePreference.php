<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;
use Config\Cookie;

class LocalePreference implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return;
        }

        $config = config(App::class);
        $locale = $request->getCookie(config(Cookie::class)->prefix . App::LOCALE_COOKIE);
        if (! is_string($locale) || ! in_array($locale, $config->supportedLocales, true)) {
            $locale = $config->defaultLocale;
        }

        $request->setLocale($locale);
        service('language')->setLocale($request->getLocale());
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
