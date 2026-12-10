<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('sahabat:about', function () {
    $this->info('SAHABAT AI · Laravel 10');
})->purpose('Display the SAHABAT AI application label');
