<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;

// Breeze handles login, register, logout, etc.
require __DIR__.'/auth.php';

// Smart "home" redirect — sends each user to their correct dashboard
Route::middleware('auth')->get('/home', function () {
    return redirect(match (auth()->user()->role) {
        'admin'      => '/admin',
        'records'    => '/dashboard/records',
        'accounting' => '/dashboard/accounting',
        'cashier'    => '/dashboard/cashier',
        'student', 'parent', 'alumni', 'teacher' => '/dashboard',
        default      => '/dashboard',
    });
})->name('home');

// Breeze Profile Routes (needed for the navigation dropdown)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// 1. End Users Dashboard (Only they can access)
Route::middleware(['auth', 'role:student,parent,alumni,teacher'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'student'])->name('dashboard');
});

// 2. Staff Dashboards (Admin can also view these for testing)
Route::middleware(['auth', 'role:records,admin'])->group(function () {
    Route::get('/dashboard/records', [DashboardController::class, 'records']);
});

Route::middleware(['auth', 'role:accounting,admin'])->group(function () {
    Route::get('/dashboard/accounting', [DashboardController::class, 'accounting']);
});

Route::middleware(['auth', 'role:cashier,admin'])->group(function () {
    Route::get('/dashboard/cashier', [DashboardController::class, 'cashier']);
});

// 3. Admin Dashboard (Only admin can access)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.dashboard');
});

// Student ticket routes (all 4 beneficiary roles)
Route::middleware(['auth', 'role:student,parent,alumni,teacher'])->group(function () {
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
});

// Ticket status (owner or staff)
Route::middleware('auth')->group(function () {
    Route::get('/status/{ticket_number}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/status/{ticket_number}', [TicketController::class, 'show'])->name('tickets.status');
});

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : view('landing');   //shows landing page to guests
})->name('landing');

