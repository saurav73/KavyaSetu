<?php

/**
 * Web route map for KavyaSetu.
 *
 * Four sections, order matters:
 *  0. Two standalone home routes (`/` welcome page, `/home` redirect to
 *     the feed) — registered first, outside any middleware group.
 *  1. Guest-only auth routes (`guest` middleware) — logged-in users are
 *     redirected away from /register and /login.
 *  2. Authenticated routes (`auth` middleware) — poem management and the
 *     /my-poems dashboard. These must be registered BEFORE the public poem
 *     routes below, otherwise generic routes like /poems/{poem:slug} would
 *     swallow specific ones like /poems/create.
 *  3. Public poem routes — the feed and published-poem pages.
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PoemController;
use Illuminate\Support\Facades\Route;

//  Public Routes

// Home / Welcome Pages
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/home', function () {
    return redirect()->route('poems.index');
})->name('home');

// Authentication Routes (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    // Throttled: without a limit these POSTs allow unlimited credential
    // guessing / account spam from one IP. Limits are per IP per minute.
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

//  Authenticated Routes (MUST be before public poem routes for correct route matching)

Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Poem Management Routes (specific routes first)
    Route::get('/poems/create', [PoemController::class, 'create'])->name('poems.create');
    // Throttled: poem creation is the only authenticated write that creates
    // new content, so cap it per IP to blunt scripted poem spam.
    Route::post('/poems', [PoemController::class, 'store'])->name('poems.store')->middleware('throttle:20,1');

    Route::get('/poems/{poem:slug}/edit', [PoemController::class, 'edit'])->name('poems.edit');
    // Throttled like poem creation above: update/delete were the only
    // authenticated writes with no rate limit, so a scripted account
    // could churn edits/deletes unbounded.
    Route::put('/poems/{poem:slug}', [PoemController::class, 'update'])->name('poems.update')->middleware('throttle:20,1');
    Route::delete('/poems/{poem:slug}', [PoemController::class, 'destroy'])->name('poems.destroy')->middleware('throttle:20,1');

    // User Dashboard
    Route::get('/my-poems', [PoemController::class, 'myPoems'])->name('poems.my');
});

// Public Poem Routes (accessible to all - generic routes last)
Route::get('/poems', [PoemController::class, 'index'])->name('poems.index');
Route::get('/poems/{poem:slug}', [PoemController::class, 'show'])->name('poems.show');