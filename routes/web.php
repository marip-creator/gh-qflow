<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FAQController;
use App\Http\Controllers\Admin\ChatbotAnalyticsController;
use App\Http\Controllers\Admin\ChatbotKeywordImprovementController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\StationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\NowServingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/auth.php';

// Role-based post-authentication destination.
Route::middleware('auth')->get('/home', function () {
    return redirect(match (auth()->user()->role) {
        'admin' => '/admin',
        'records' => '/dashboard/records',
        'accounting' => '/dashboard/accounting',
        'cashier' => '/dashboard/cashier',
        'student', 'parent', 'alumni', 'teacher' => '/dashboard',
        default => '/dashboard',
    });
})->name('home');

// Shared authenticated profile routes.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Student, parent, alumni, and teacher routes.
Route::middleware(['auth', 'role:student,parent,alumni,teacher'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'student'])->name('dashboard');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::post('/tickets/{ticket}/cancel', [TicketController::class, 'cancelOwnTicket'])->name('tickets.cancel');
});

// Records staff and administrators.
// Records Intake and Release share one ten-window occupancy pool.
Route::prefix('dashboard/records')
    ->middleware(['auth', 'role:records,admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'records'])->name('records.dashboard');

        Route::post('/call-intake', [TicketController::class, 'callRecordsIntake'])->name('records.call.intake');
        Route::post('/forward-accounting/{ticket}', [TicketController::class, 'forwardToAccounting'])->name('records.forward.accounting');
        Route::post('/cancel/{ticket}', [TicketController::class, 'cancelTicket'])->name('records.cancel');
        Route::post('/call-release', [TicketController::class, 'callRelease'])->name('records.call.release');
        Route::post('/complete/{ticket}', [TicketController::class, 'completeTicket'])->name('records.complete');
        Route::post('/hold/{ticket}', [TicketController::class, 'holdTicket'])->name('records.hold');
        Route::post('/recall/{ticket}', [TicketController::class, 'recallTicket'])->name('records.recall');
    });

// Accounting staff and administrators.
Route::prefix('dashboard/accounting')
    ->middleware(['auth', 'role:accounting,admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'accounting'])->name('accounting.dashboard');

        Route::post('/call', [TicketController::class, 'callAccounting'])->name('accounting.call');
        Route::post('/forward-cashier/{ticket}', [TicketController::class, 'forwardToCashier'])->name('accounting.forward.cashier');
        Route::post('/return-records/{ticket}', [TicketController::class, 'returnToRecords'])->name('accounting.return.records');
        Route::post('/hold/{ticket}', [TicketController::class, 'holdTicket'])->name('accounting.hold');
        Route::post('/recall/{ticket}', [TicketController::class, 'recallTicket'])->name('accounting.recall');
        Route::post('/cancel/{ticket}', [TicketController::class, 'cancelTicket'])->name('accounting.cancel');
    });

// Cashier staff and administrators.
Route::prefix('dashboard/cashier')
    ->middleware(['auth', 'role:cashier,admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'cashier'])->name('cashier.dashboard');

        Route::post('/call', [TicketController::class, 'callCashier'])->name('cashier.call');
        Route::post('/pay/{ticket}', [TicketController::class, 'pay'])->name('cashier.pay');
        Route::post('/hold/{ticket}', [TicketController::class, 'holdTicket'])->name('cashier.hold');
        Route::post('/recall/{ticket}', [TicketController::class, 'recallTicket'])->name('cashier.recall');
        Route::post('/cancel/{ticket}', [TicketController::class, 'cancelTicket'])->name('cashier.cancel');
    });

// Admin-only pages and actions.
Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('admin.users.toggle');
        Route::post('/users/{user}/reset', [UserController::class, 'resetPassword'])->name('admin.users.reset');

        Route::get('/stations', [StationController::class, 'index'])->name('admin.stations');
        Route::post('/stations/{station}/toggle', [StationController::class, 'toggle'])->name('admin.stations.toggle');

        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('admin.reports.csv');

        Route::get('/chatbot/analytics', [ChatbotAnalyticsController::class, 'index'])->name('admin.chatbot.analytics');
        Route::post('/chatbot/keywords', [ChatbotKeywordImprovementController::class, 'store'])->name('admin.chatbot.keywords.store');

        Route::get('/faqs', [FAQController::class, 'index'])->name('admin.faqs');
        Route::post('/faqs', [FAQController::class, 'store'])->name('admin.faqs.store');
        Route::put('/faqs/{faq}', [FAQController::class, 'update'])->name('admin.faqs.update');
        Route::post('/faqs/{faq}/toggle', [FAQController::class, 'toggle'])->name('admin.faqs.toggle');
        Route::post('/faqs/unanswered/{log}/convert', [FAQController::class, 'convert'])->name('admin.faqs.convert');
        Route::post('/faqs/unanswered/{log}/dismiss', [FAQController::class, 'dismiss'])->name('admin.faqs.dismiss');
        Route::post('/faqs/ambiguous/{log}/review', [FAQController::class, 'reviewAmbiguous'])->name('admin.faqs.ambiguous.review');
        Route::post('/faqs/ambiguous/{log}/dismiss', [FAQController::class, 'dismissAmbiguous'])->name('admin.faqs.ambiguous.dismiss');
    });

// Ticket status page and authenticated live-state polling endpoint.
Route::middleware('auth')->group(function () {
    Route::get('/status/{ticket_number}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/status/{ticket_number}/state', [TicketController::class, 'state'])->name('tickets.state');
});

// Public privacy notice is available to both guests and authenticated users.
Route::view('/privacy', 'privacy')->name('privacy');

// API, public display, and landing page.
Route::get('/api/now-serving', [NowServingController::class, 'index'])->name('api.now-serving');
Route::post('/api/chatbot', [ChatbotController::class, 'ask'])->middleware('throttle:chatbot')->name('api.chatbot');
Route::get('/display', fn () => view('display'))->name('display');

Route::get('/', function () {
    return auth()->check() ? redirect()->route('home') : view('landing');
})->name('landing');