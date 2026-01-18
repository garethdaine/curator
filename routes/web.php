<?php

use App\Livewire\Dashboard;
use App\Livewire\ArticleList;
use Illuminate\Support\Facades\Route;

Route::get('/', Dashboard::class)->name('dashboard');
Route::get('/articles', ArticleList::class)->name('articles');
