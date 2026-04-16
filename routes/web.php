<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/docs/swagger');

Route::view('/docs/swagger', 'swagger');
