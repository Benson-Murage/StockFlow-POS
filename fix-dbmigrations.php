<?php
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('tests'));
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}

foreach ($files as $file) {
    $content = file_get_contents($file);
    if (strpos($content, 'DatabaseMigrations') !== false) {
        $content = str_replace('DatabaseMigrations', 'RefreshDatabase', $content);
        file_put_contents($file, $content);
        echo "Fixed: $file\n";
    }
}
