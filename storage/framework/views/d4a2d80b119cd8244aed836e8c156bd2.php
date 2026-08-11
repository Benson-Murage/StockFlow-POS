<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <!-- <link rel="icon" type="image/x-icon" href="<?php echo e(asset('stockflowpos-icon.png')); ?>"> -->
        <?php
            $appIcon = \App\Models\Setting::where('meta_key', 'app_icon')->value('meta_value');
        ?>
        <link rel="icon" type="image/x-icon" href="<?php echo e($appIcon ? \Illuminate\Support\Facades\Storage::url($appIcon) : asset('stockflowpos-icon.png')); ?>">
        <title inertia><?php echo e(config('app.name', 'StockFlowPOS')); ?></title>
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-8R5WFKSK8N"></script>
        <script nonce="<?php echo e(Vite::cspNonce()); ?>">
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'G-8R5WFKSK8N');
        </script>
        <?php echo app('Tighten\Ziggy\BladeRouteGenerator')->generate(null, Vite::cspNonce()); ?>
        <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>
        <?php echo app('Illuminate\Foundation\Vite')(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"]); ?>
        <?php if (!isset($__inertiaSsrDispatched)) { $__inertiaSsrDispatched = true; $__inertiaSsrResponse = app(\Inertia\Ssr\Gateway::class)->dispatch($page); }  if ($__inertiaSsrResponse) { echo $__inertiaSsrResponse->head; } ?>

        <link rel="stylesheet" href="<?php echo e(asset('css/custom.css')); ?>">
    </head>
    <body class="font-sans antialiased">
        <?php if (!isset($__inertiaSsrDispatched)) { $__inertiaSsrDispatched = true; $__inertiaSsrResponse = app(\Inertia\Ssr\Gateway::class)->dispatch($page); }  if ($__inertiaSsrResponse) { echo $__inertiaSsrResponse->body; } else { ?><div id="app" data-page="<?php echo e(json_encode($page)); ?>"></div><?php } ?>
        <script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/numeral.js/1.0.3/numeral.min.js"></script>
    </body>
</html>
<?php /**PATH D:\StockFlow-POS\resources\views/app.blade.php ENDPATH**/ ?>