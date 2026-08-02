<?php
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('tests'));
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}

$fixed = 0;
foreach ($files as $file) {
    $content = file_get_contents($file);
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        file_put_contents($file, substr($content, 3));
        echo "Fixed: $file\n";
        $fixed++;
    }
}
echo "Fixed $fixed files\n";
