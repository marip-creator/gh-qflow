<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo e(config('app.name', 'QFlow')); ?></title>

    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet"
    />

    
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>

<body class="font-sans antialiased text-slate-900">
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-10 sm:px-6">


        
        <main class="w-full sm:max-w-md">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">
                <?php echo e($slot); ?>

            </div>
        </main>

        
        <footer class="mt-6 text-center text-xs text-slate-500">
            &copy; <?php echo e(date('Y')); ?> QFlow. All rights reserved.
        </footer>

    </div>
</body>
</html><?php /**PATH C:\xampp\htdocs\gh-qflow\resources\views/layouts/guest.blade.php ENDPATH**/ ?>