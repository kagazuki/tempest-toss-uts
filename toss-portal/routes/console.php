<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:portal', function () {
    $this->comment('Tempest Student Services is ready for local development.');
})->purpose('Display portal information');
