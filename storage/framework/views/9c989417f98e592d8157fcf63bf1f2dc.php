
<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> 
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold leading-tight text-slate-800">
                    <?php echo e(__('Admin Dashboard')); ?>

                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Monitor QFlow operations and manage the system.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
                Administrator
            </span>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <!-- Welcome Card -->
            <div class="overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 to-blue-800 shadow-lg">
                <div class="p-6 text-white sm:p-8">
                    <p class="text-sm font-medium text-blue-200">
                        QFlow System Administration
                    </p>

                    <h3 class="mt-2 text-2xl font-bold sm:text-3xl">
                        Welcome, <?php echo e(Auth::user()->name); ?>!
                    </h3>

                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">
                        Manage the QFlow system from one place. View system
                        summaries, monitor station activity, and oversee
                        user accounts.
                    </p>

                    <div class="mt-5">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium text-white">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            Admin Dashboard
                        </span>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

                <!-- Total Users -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Total Users
                            </p>
                            <p class="mt-2 text-3xl font-bold text-slate-800">
                                --
                            </p>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="10" cy="7" r="4"/>
                                <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Registered accounts across the system
                    </p>
                </div>

                <!-- Total Tickets -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Total Tickets
                            </p>
                            <p class="mt-2 text-3xl font-bold text-slate-800">
                                --
                            </p>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100 text-violet-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M4 4h16v16H4z"/>
                                <path d="M8 8h8M8 12h8M8 16h4"/>
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Tickets created by students
                    </p>
                </div>

                <!-- Waiting Queue -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Waiting Queue
                            </p>
                            <p class="mt-2 text-3xl font-bold text-slate-800">
                                --
                            </p>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 6v6l4 2"/>
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Tickets awaiting service
                    </p>
                </div>

                <!-- Completed Tickets -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Completed Tickets
                            </p>
                            <p class="mt-2 text-3xl font-bold text-slate-800">
                                --
                            </p>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <path d="m9 11 3 3L22 4"/>
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Tickets marked as completed
                    </p>
                </div>

            </div>

            <!-- System Overview -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                <!-- Station Overview -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-lg font-bold text-slate-800">
                                Station Overview
                            </h4>
                            <p class="mt-1 text-sm text-slate-500">
                                QFlow service departments
                            </p>
                        </div>

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-5 w-5"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1"/>
                                <rect x="14" y="3" width="7" height="7" rx="1"/>
                                <rect x="14" y="14" width="7" height="7" rx="1"/>
                                <rect x="3" y="14" width="7" height="7" rx="1"/>
                            </svg>
                        </div>
                    </div>

                    <div class="mt-5 divide-y divide-slate-100">
                        <div class="flex items-center justify-between py-4">
                            <div class="flex items-center gap-3">
                                <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                                <span class="text-sm font-medium text-slate-700">
                                    Records Station
                                </span>
                            </div>
                            <span class="text-xs font-medium text-slate-400">
                                No data
                            </span>
                        </div>

                        <div class="flex items-center justify-between py-4">
                            <div class="flex items-center gap-3">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                <span class="text-sm font-medium text-slate-700">
                                    Accounting Station
                                </span>
                            </div>
                            <span class="text-xs font-medium text-slate-400">
                                No data
                            </span>
                        </div>

                        <div class="flex items-center justify-between py-4">
                            <div class="flex items-center gap-3">
                                <span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span>
                                <span class="text-sm font-medium text-slate-700">
                                    Cashier Station
                                </span>
                            </div>
                            <span class="text-xs font-medium text-slate-400">
                                No data
                            </span>
                        </div>

                        <div class="flex items-center justify-between py-4">
                            <div class="flex items-center gap-3">
                                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                                <span class="text-sm font-medium text-slate-700">
                                    Student Portal
                                </span>
                            </div>
                            <span class="text-xs font-medium text-slate-400">
                                No data
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Administration Tools -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h4 class="text-lg font-bold text-slate-800">
                        Administration Tools
                    </h4>
                    <p class="mt-1 text-sm text-slate-500">
                        Future system management features
                    </p>

                    <div class="mt-5 space-y-4">

                        <div class="flex items-start gap-3 rounded-xl border border-slate-100 p-4">
                            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="2"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="10" cy="7" r="4"/>
                                    <path d="M20 8v6M23 11h-6"/>
                                </svg>
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-slate-800">
                                    User Management
                                </h5>
                                <p class="mt-1 text-sm leading-5 text-slate-500">
                                    Manage student and staff accounts and roles.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-xl border border-slate-100 p-4">
                            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="2"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <path d="M3 3v18h18"/>
                                    <path d="m19 9-5 5-4-4-3 3"/>
                                </svg>
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-slate-800">
                                    Reports and Analytics
                                </h5>
                                <p class="mt-1 text-sm leading-5 text-slate-500">
                                    Review queue performance and station activity.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-xl border border-slate-100 p-4">
                            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="2"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-slate-800">
                                    System Settings
                                </h5>
                                <p class="mt-1 text-sm leading-5 text-slate-500">
                                    Configure system options and service settings.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

            <!-- Placeholder Notice -->
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                <div class="flex gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="mt-0.5 h-5 w-5 flex-shrink-0 text-blue-600"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 16v-4M12 8h.01"/>
                    </svg>

                    <div>
                        <h4 class="text-sm font-semibold text-blue-900">
                            Dashboard preview
                        </h4>
                        <p class="mt-1 text-sm leading-6 text-blue-800">
                            All summary values and station statuses are placeholders.
                            They will display real information after the dashboard
                            is connected to your users, tickets, and queue database.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\gh-qflow\resources\views/dashboards/admin.blade.php ENDPATH**/ ?>