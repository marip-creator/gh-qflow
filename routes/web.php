<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\RecordsController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\Api\NowServingController;
use App\Http\Controllers\ChatbotController;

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
    Route::post('/{ticket}/hold', [RecordsController::class, 'holdTicket'])->name('records.hold');
    Route::post('/{ticket}/recall', [RecordsController::class, 'recallTicket'])->name('records.recall');
});

Route::middleware(['auth', 'role:accounting,admin'])->group(function () {
    Route::get('/dashboard/accounting', [DashboardController::class, 'accounting']);
    Route::post('/{ticket}/hold', [AccountingController::class, 'holdTicket'])->name('accounting.hold');
    Route::post('/{ticket}/recall', [AccountingController::class, 'recallTicket'])->name('accounting.recall'); 
});

Route::middleware(['auth', 'role:cashier,admin'])->group(function () {
    Route::get('/dashboard/cashier', [DashboardController::class, 'cashier']);
    Route::post('/{ticket}/hold', [CashierController::class, 'holdTicket'])->name('cashier.hold');
    Route::post('/{ticket}/recall', [CashierController::class, 'recallTicket'])->name('cashier.recall');
    Route::get('/dashboard/records', [DashboardController::class, 'records'])->name('records.index');
    Route::post('/records/call-intake', [TicketController::class, 'callRecordsIntake'])->name('records.call.intake');
    Route::post('/records/forward-accounting/{ticket}', [TicketController::class, 'forwardToAccounting'])->name('records.forward.accounting');
    Route::post('/records/cancel/{ticket}', [TicketController::class, 'cancelTicket'])->name('records.cancel');
    Route::post('/records/call-release', [TicketController::class, 'callRelease'])->name('records.call.release');
    Route::post('/records/complete/{ticket}', [TicketController::class, 'completeTicket'])->name('records.complete');
});

Route::middleware(['auth', 'role:accounting,admin'])->group(function () {
    Route::get('/dashboard/accounting', [DashboardController::class, 'accounting'])->name('accounting.index');
    Route::post('/accounting/call', [TicketController::class, 'callAccounting'])->name('accounting.call');
    Route::post('/accounting/forward-cashier/{ticket}', [TicketController::class, 'forwardToCashier'])->name('accounting.forward.cashier');
    Route::post('/accounting/return-records/{ticket}', [TicketController::class, 'returnToRecords'])->name('accounting.return.records');
});

Route::middleware(['auth', 'role:cashier,admin'])->group(function () {
    Route::get('/dashboard/cashier', [DashboardController::class, 'cashier'])->name('cashier.index');
    Route::post('/dashboard/cashier/call', [TicketController::class, 'callCashier'])->name('cashier.call');
    Route::post('/dashboard/cashier/pay/{ticket}', [TicketController::class, 'pay'])->name('cashier.pay');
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

// Staff Dashboards
Route::middleware(['auth', 'role:records,admin'])->prefix('dashboard/records')->group(function () {
    Route::get('/', [RecordsController::class, 'index'])->name('records.dashboard');
    Route::post('/call-intake', [RecordsController::class, 'callNextIntake'])->name('records.callIntake');
    Route::post('/call-release', [RecordsController::class, 'callNextRelease'])->name('records.callRelease');
    Route::post('/{ticket}/fee', [RecordsController::class, 'enterFee'])->name('records.enterFee');
    Route::post('/{ticket}/forward', [RecordsController::class, 'forwardToAccounting'])->name('records.forward');
    Route::post('/{ticket}/cancel', [RecordsController::class, 'cancelTicket'])->name('records.cancel');
    Route::post('/{ticket}/complete', [RecordsController::class, 'markReleased'])->name('records.complete');
});

Route::middleware(['auth', 'role:accounting,admin'])->prefix('dashboard/accounting')->group(function () {
    Route::get('/', [AccountingController::class, 'index'])->name('accounting.dashboard');
    Route::post('/call', [AccountingController::class, 'callNext'])->name('accounting.call');
    Route::post('/{ticket}/forward', [AccountingController::class, 'signAndForward'])->name('accounting.forward');
    Route::post('/{ticket}/return', [AccountingController::class, 'returnToRecords'])->name('accounting.return');
});

Route::middleware(['auth', 'role:cashier,admin'])->prefix('dashboard/cashier')->group(function () {
    Route::get('/', [CashierController::class, 'index'])->name('cashier.dashboard');
    Route::post('/call', [CashierController::class, 'callNext'])->name('cashier.call');
    Route::post('/{ticket}/cash', [CashierController::class, 'markPaidCash'])->name('cashier.cash');
    Route::post('/{ticket}/online', [CashierController::class, 'markPaidOnline'])->name('cashier.online');
    Route::post('/{ticket}/waived', [CashierController::class, 'markWaived'])->name('cashier.waived');
    Route::post('/{ticket}/return', [CashierController::class, 'returnToAccounting'])->name('cashier.return');
});

// Public API for Display
Route::get('/api/now-serving', [NowServingController::class, 'index'])->name('api.now-serving');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : view('landing');   //shows landing page to guests
})->name('landing');

// Chatbot API (Public)
Route::post('/api/chatbot', [ChatbotController::class, 'ask'])->name('api.chatbot');

Route::get('/display', function () {
    return view('display');
})->name('display');
})->name('landing');
