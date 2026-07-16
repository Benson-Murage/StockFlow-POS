<!DOCTYPE html>
<html>
<head>
    <title>Upload ZIP File for Upgrade</title>
</head>
<body>
    <h1>Upload ZIP File to Upgrade Application</h1>

    <?php if(session('success')): ?>
        <p style="color: green;"><?php echo e(session('success')); ?></p>
    <?php endif; ?>

    <?php if(session('error')): ?>
        <p style="color: red;"><?php echo e(session('error')); ?></p>
    <?php endif; ?>

    <form action="<?php echo e(route('upload.handle')); ?>" method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <label for="zip_file">Upload upgrade file:</label>
        <input type="file" name="zip_file" id="zip_file" required>
        <button type="submit">Upload</button>
    </form>
</body>
</html>
<?php /**PATH D:\StockFlow-POS\resources\views\upload.blade.php ENDPATH**/ ?>