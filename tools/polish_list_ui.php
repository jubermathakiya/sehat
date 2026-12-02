<?php

$root = dirname(__DIR__) . '/resources/views';
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

foreach ($it as $f) {
    if (!$f->isFile() || !str_ends_with($f->getFilename(), '.blade.php')) {
        continue;
    }

    $path = $f->getPathname();
    $content = file_get_contents($path);
    $updated = str_replace(
        [
            'sehat-theme.css?v=4',
            'class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top"',
        ],
        [
            'sehat-theme.css?v=5',
            'class="sehat-form-actions"',
        ],
        $content
    );

    if ($updated !== $content) {
        file_put_contents($path, $updated);
        echo 'Updated ' . str_replace('\\', '/', substr($path, strlen(dirname(__DIR__)) + 1)) . PHP_EOL;
    }
}

echo "OK\n";
