<?php

use App\Http\Controllers\LabPrintController;
use App\Http\Controllers\PrintDeskController;
use App\Http\Controllers\PrintLoginController;
use App\Http\Middleware\RequirePrintOwner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// Each URL has its own Blade page. Use the route name when linking from a view.
Route::view('/', 'welcome')->name('home');
Route::permanentRedirect('/welcome', '/');

Route::get('/project', function (): View {
    return view('Project');
})->name('project');

// Route::view is the shorter form of the GET example above.
Route::view('/skills', 'Skills')->name('skills');
Route::view('/certificates', 'Certificates')->name('certificates');
Route::view('/about', 'About')->name('about');
Route::view('/contact', 'contact')->name('contact');

Route::get('/dashboard', [PrintLoginController::class, 'create'])->name('dashboard');
Route::get('/admin', fn (): RedirectResponse => to_route('lab-prints.desk'))->name('admin');

Route::prefix('lab-prints')->name('lab-prints.')->group(function (): void {
    Route::get('/', [LabPrintController::class, 'create'])->name('create');
    Route::post('/', [LabPrintController::class, 'store'])->middleware('throttle:60,1,print-create')->name('store');
    Route::get('ticket', [LabPrintController::class, 'show'])->name('ticket');

    Route::get('desk/login', [PrintLoginController::class, 'create'])->name('login');
    Route::post('desk/login', [PrintLoginController::class, 'store'])->middleware('throttle:5,1,print-login')->name('login.store');

    Route::prefix('desk')->middleware(RequirePrintOwner::class)->group(function (): void {
        Route::get('/', [PrintDeskController::class, 'index'])->name('desk');
        Route::get('print-lab', [PrintDeskController::class, 'records'])->name('records');
        Route::post('import', [PrintDeskController::class, 'import'])->name('import');
        Route::post('{id}/ready', [PrintDeskController::class, 'markReady'])->whereNumber('id')->name('ready');
        Route::delete('{id}/ready', [PrintDeskController::class, 'undoReady'])->whereNumber('id')->name('undo-ready');
        Route::get('{id}/receipt', [PrintDeskController::class, 'receipt'])->whereNumber('id')->name('receipt');
        Route::post('verify', [PrintDeskController::class, 'verify'])->name('verify');
        Route::post('redeem', [PrintDeskController::class, 'redeem'])->name('redeem');
        Route::post('logout', [PrintLoginController::class, 'destroy'])->name('logout');
    });
});

// Keep older bookmarks working without creating duplicate pages for search engines.
Route::permanentRedirect('/projects', '/project');
Route::permanentRedirect('/Projects', '/project');
foreach (['project', 'skills', 'certificates', 'about', 'contact'] as $page) {
    Route::permanentRedirect('/'.ucfirst($page), '/'.$page);
}
