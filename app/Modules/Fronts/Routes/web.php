<?php

declare(strict_types=1);

use App\Modules\Fronts\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->get('/', HomeController::class)->name('home');
