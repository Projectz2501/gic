<?php

namespace App\Libraries\Traits;

trait Select2
{
    private const SELECT2_SECTION = 'gic.select2';

    public function select2(?string $placeholder = null): string
    {
        if ($this->renderSection(self::SELECT2_SECTION, true) === '') {
            $this->section(self::SELECT2_SECTION);
            echo '1';
            $this->endSection();
        }

        return $placeholder === null
            ? 'data-gic-select2'
            : 'data-gic-select2 data-placeholder="' . esc($placeholder, 'attr') . '"';
    }

    public function select2Assets(): ?array
    {
        if ($this->renderSection(self::SELECT2_SECTION) === '') {
            return null;
        }

        return [
            'styles' => [
                base_url('assets/vendor/select2/select2.min.css'),
                base_url('assets/css/select2.css'),
            ],
            'scripts' => [
                base_url('assets/vendor/jquery/jquery.min.js'),
                base_url('assets/vendor/select2/select2.min.js'),
                base_url('assets/js/select2.js') . '?v=' . filemtime(FCPATH . 'assets/js/select2.js'),
            ],
        ];
    }
}
