<?php

use App\Helper\Helper;
use App\Http\Controllers\HomeController;
use App\Models\Host;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


Route::get('/',[HomeController::class,'home']);
Route::post('/delete-message',[HomeController::class,'deleteMessage']);
