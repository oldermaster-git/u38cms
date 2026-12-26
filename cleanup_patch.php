<?php
header('Content-Type: text/plain; charset=utf-8');
$toRemove = [
    'src/Modules/Blog/TagService.php',
    'database/migrations/2026_12_22_000003_create_blog_tags_tables.php',
];
foreach ($toRemove as $f) {
    if (file_exists(__DIR__ . '/' . $f) && unlink(__DIR__ . '/' . $f)) {
        echo "[DEL] {$f}\n";
    }
}
@unlink(__FILE__);
echo "Очистка устаревших файлов завершена.\n";