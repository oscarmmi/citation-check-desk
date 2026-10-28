<?php

use App\Http\Controllers\AnswerCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnswerCheckController::class, 'index'])->name('home');
Route::post('/checks', [AnswerCheckController::class, 'store'])->name('checks.store');
