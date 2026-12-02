<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" type="image/png" href="/img/logo-dark.png" />
    <title><?php echo e(config('app.name')); ?> - <?php echo $__env->yieldContent('title'); ?></title>

    
    <script>
        (function() {
            var theme = null;
            try {
                theme = localStorage.getItem('ksdas-theme');
            } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.classList.toggle('dark', theme === 'dark');
        })();
    </script>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

    <style>[x-cloak] { display: none !important; }</style>
</head>

<body>
    <?php echo $__env->yieldContent('content'); ?>

    <script>
        function showPreloader() {}
        function hidePreloader() {}
    </script>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts(); ?>

    <?php echo $__env->yieldContent('others-js'); ?>
</body>

</html>
<?php /**PATH C:\Users\deonb\OneDrive\Desktop\kelompok 3\KSDAS-Kerjasama-Data-and-Analytic-System-\resources\views/layouts/auth-ksdas.blade.php ENDPATH**/ ?>