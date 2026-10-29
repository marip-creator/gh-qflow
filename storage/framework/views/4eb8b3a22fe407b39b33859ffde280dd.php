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
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                    Student Dashboard
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Manage your inquiries and service requests with QFlow.
                </p>
            </div>

            <span class="mt-2 inline-flex w-fit items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 sm:mt-0">
                Student Account
            </span>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="min-h-screen bg-slate-100 py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 to-blue-500 p-8 text-white shadow-lg sm:p-10">

                <div class="relative z-10 max-w-2xl">
                    <p class="text-sm font-medium text-blue-100">
                        Welcome to QFlow
                    </p>

                    <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                        Hello, <?php echo e(Auth::user()->name); ?>!
                    </h1>

                    <p class="mt-4 max-w-xl text-sm leading-6 text-blue-50 sm:text-base">
                        Welcome to your student dashboard. You can use QFlow
                        to submit service requests and keep track of your
                        inquiries in one convenient place.
                    </p>

                    
                    <button
                        type="button"
                        onclick="alert('Ticket submission will be available soon!')"
                        class="mt-7 inline-flex items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-bold text-blue-700 shadow-md transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-blue-600"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4v16m8-8H4"
                            />
                        </svg>

                        File Ticket
                    </button>
                </div>

                
                <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white opacity-10"></div>
                <div class="pointer-events-none absolute -bottom-20 right-28 h-48 w-48 rounded-full bg-white opacity-10"></div>
            </div>

            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-6 w-6"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                        </div>

                        <div>
                            <h3 class="font-semibold text-slate-900">
                                My Account
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                You are signed in as
                                <?php echo e(Auth::user()->name); ?>.
                            </p>
                        </div>
                    </div>
                </div>

                
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-6 w-6"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 7h6m-6 4h6"
                                />
                            </svg>
                        </div>

                        <div>
                            <h3 class="font-semibold text-slate-900">
                                My Tickets
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Ticket tracking will be available soon.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                <p class="text-sm leading-6 text-blue-800">
                    <strong>Note:</strong> Ticket filing and tracking are
                    currently placeholders. Ticket submission functionality
                    will be added in a future update.
                </p>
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
<?php endif; ?><?php /**PATH C:\xampp\htdocs\gh-qflow\resources\views/dashboards/student.blade.php ENDPATH**/ ?>