<?php

declare(strict_types=1);

// Explicit portable loader for locked SyntaxTheme component runtime dependencies.
if (class_exists(\Twig\Environment::class, false)) {
    if (\Twig\Environment::VERSION !== '3.32.1') throw new RuntimeException('Incompatible Twig already loaded');
} else {
    spl_autoload_register(static function (string $class): void {
        $prefixes = [
            'SyntaxTheme\\' => __DIR__.'/src',
            'Twig\\' => __DIR__.'/dependencies/twig/twig/src',
            'Symfony\\Polyfill\\Ctype\\' => __DIR__.'/dependencies/symfony/polyfill-ctype',
            'Symfony\\Polyfill\\Mbstring\\' => __DIR__.'/dependencies/symfony/polyfill-mbstring',
        ];
        foreach ($prefixes as $prefix => $dir) {
            if (!str_starts_with($class,$prefix)) continue;
            $path=$dir.'/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
            if (is_file($path)) require_once $path;
            return;
        }
    });
    foreach ([
        'symfony/deprecation-contracts/function.php',
        'symfony/polyfill-ctype/bootstrap.php',
        'symfony/polyfill-mbstring/bootstrap.php',
        'twig/twig/src/Resources/core.php',
        'twig/twig/src/Resources/debug.php',
        'twig/twig/src/Resources/escaper.php',
        'twig/twig/src/Resources/string_loader.php',
    ] as $file) require_once __DIR__.'/dependencies/'.$file;
}
// Register our namespace even when the exact Twig runtime was already loaded.
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class,'SyntaxTheme\\')) return;
    $path=__DIR__.'/src/'.str_replace('\\','/',substr($class,strlen('SyntaxTheme\\'))).'.php';
    if(is_file($path)) require_once $path;
});
