<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    $this->comment('PearlHub API runtime surface restored.');
})->purpose('Display a runtime readiness message');
