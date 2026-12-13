<?php

declare(strict_types=1);

use App\Http\Controllers\GreetingController;
use Illuminate\Support\Facades\Route;

Route::get('/greeting', GreetingController::class);
