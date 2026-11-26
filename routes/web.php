<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\PortfolioController::class,'index'])->name('home');
Route::get('/portfolio', [\App\Http\Controllers\PortfolioController::class,'index'])->name('portfolio.index');
Route::get('/portfolio/{slug}', [\App\Http\Controllers\PortfolioController::class,'show'])->name('portfolio.show');
Route::post('/contact', [\App\Http\Controllers\PortfolioController::class,'contact'])->middleware('throttle:5,1')->name('contact.store');
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login',[\App\Http\Controllers\Admin\AuthController::class,'form'])->name('login');
        Route::post('login',[\App\Http\Controllers\Admin\AuthController::class,'login'])->middleware('throttle:20,1')->name('login.store');
    });
    Route::middleware(['auth','admin'])->group(function () {
        Route::get('/',fn ()=>redirect()->route('admin.dashboard'));
        Route::get('dashboard',\App\Http\Controllers\Admin\DashboardController::class)->name('dashboard');
        Route::post('logout',[\App\Http\Controllers\Admin\AuthController::class,'logout'])->name('logout');
        Route::get('change-password',[\App\Http\Controllers\Admin\AuthController::class,'passwordForm'])->name('password.edit');
        Route::put('change-password',[\App\Http\Controllers\Admin\AuthController::class,'password'])->name('password.update');
        Route::resource('projects',\App\Http\Controllers\Admin\ProjectController::class);
        Route::patch('projects/{project}/status',[\App\Http\Controllers\Admin\ProjectController::class,'status'])->name('projects.status');
        Route::get('projects/{project}/preview',[\App\Http\Controllers\Admin\ProjectController::class,'preview'])->name('projects.preview');
        Route::delete('project-images/{image}',[\App\Http\Controllers\Admin\ProjectController::class,'removeImage'])->name('images.destroy');
        foreach (['categories','services'] as $kind) {
            Route::get($kind,[\App\Http\Controllers\Admin\ContentController::class,'index'])->defaults('kind',$kind)->name($kind.'.index');
            Route::get($kind.'/create',[\App\Http\Controllers\Admin\ContentController::class,'create'])->defaults('kind',$kind)->name($kind.'.create');
            Route::post($kind,[\App\Http\Controllers\Admin\ContentController::class,'store'])->defaults('kind',$kind)->name($kind.'.store');
            Route::get($kind.'/{id}/edit',[\App\Http\Controllers\Admin\ContentController::class,'edit'])->defaults('kind',$kind)->name($kind.'.edit');
            Route::put($kind.'/{id}',[\App\Http\Controllers\Admin\ContentController::class,'update'])->defaults('kind',$kind)->name($kind.'.update');
            Route::delete($kind.'/{id}',[\App\Http\Controllers\Admin\ContentController::class,'destroy'])->defaults('kind',$kind)->name($kind.'.destroy');
        }
        Route::get('settings',[\App\Http\Controllers\Admin\SettingsController::class,'edit'])->name('settings.edit');
        Route::put('settings',[\App\Http\Controllers\Admin\SettingsController::class,'update'])->name('settings.update');
        Route::get('enquiries',[\App\Http\Controllers\Admin\EnquiryController::class,'index'])->name('enquiries.index');
        Route::get('enquiries/{message}',[\App\Http\Controllers\Admin\EnquiryController::class,'show'])->name('enquiries.show');
        Route::patch('enquiries/{message}/status',[\App\Http\Controllers\Admin\EnquiryController::class,'status'])->name('enquiries.status');
        Route::delete('enquiries/{message}',[\App\Http\Controllers\Admin\EnquiryController::class,'destroy'])->name('enquiries.destroy');
    });
});
