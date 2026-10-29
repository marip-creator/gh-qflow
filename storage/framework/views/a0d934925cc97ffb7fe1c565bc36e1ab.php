<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo e(config('app.name', 'QFlow')); ?></title>

    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>

<body class="font-sans antialiased text-slate-900 bg-slate-100 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">
    
    <div class="flex-1 flex flex-col items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
        
        <main class="w-full max-w-md sm:max-w-lg md:max-w-xl transition-all duration-300">
            <?php echo e($slot); ?>

        </main>
    </div>

    
    <footer class="py-4 text-center text-xs text-slate-500">
        &copy; <?php echo e(date('Y')); ?> QFlow. All rights reserved.
    </footer>

</body>
</html><?php /**PATH C:\xampp\htdocs\gh-qflow\resources\views/layouts/guest.blade.php ENDPATH**/ ?>