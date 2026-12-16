<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:portal', function () {
    $this->comment('Cakrawala Student Services is ready for local development.');
})->purpose('Display portal information');
