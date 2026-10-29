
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
                    <?php echo e(__('Records Station')); ?>

                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Manage the queue and assist students with their records.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                Records Staff
            </span>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <!-- Welcome Card -->
            <div class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 to-indigo-600 shadow-lg">
                <div class="flex flex-col gap-6 p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-blue-100">
                            QFlow Records Station
                        </p>

                        <h3 class="mt-2 text-2xl font-bold sm:text-3xl">
                            Welcome, <?php echo e(Auth::user()->name); ?>!
                        </h3>

                        <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">
                            You are logged in as Records Staff. Use this station
                            to assist students and manage queue calls.
                        </p>
                    </div>

                    <div class="flex-shrink-0">
                        <button
                            type="button"
                            onclick="alert('The Call Next feature will be available soon!')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-blue-700 shadow transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-blue-700"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-5 w-5"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M5 12h14"/>
                                <path d="m12 5 7 7-7 7"/>
                            </svg>
                            Call Next
                        </button>
                    </div>
                </div>
            </div>

            <!-- Dashboard Cards -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                <!-- Station Status -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M7 8h10M7 12h6M7 16h4"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-semibold text-slate-800">
                                Records Station
                            </h4>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Your staff dashboard is ready. Queue handling
                                features can be connected here later.
                            </p>
                            <span class="mt-3 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                Setup in progress
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Queue Management -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-6 w-6"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-semibold text-slate-800">
                                Queue Management
                            </h4>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Calling the next ticket and viewing waiting
                                students will be available when queue
                                functionality is implemented.
                            </p>
                            <span class="mt-3 inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                Coming soon
                            </span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Information Notice -->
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
                            The Call Next button currently shows a placeholder
                            message. It does not call a real ticket or change
                            the queue yet.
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
<?php /**PATH C:\xampp\htdocs\gh-qflow\resources\views/dashboards/records.blade.php ENDPATH**/ ?>