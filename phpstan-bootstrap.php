<?php

declare(strict_types=1);
//
//declare(strict_types=1);
//
//use Illuminate\Container\Container;
//
//// Définir la version de Laravel attendue par Larastan (ici 12.x)
//if (!defined('Larastan\\Larastan\\LARAVEL_VERSION')) {
//    define('Larastan\\Larastan\\LARAVEL_VERSION', '12.0.0');
//}
//
//require __DIR__ . '/vendor/autoload.php';
//
//// Si le container de base n'a pas configPath(), on installe un faux Application
//if (!method_exists(Container::class, 'configPath')) {
//    // Petite classe "Application" minimale pour PHPStan / Larastan
//    class PhpStanFakeApplication extends Container
//    {
//        public function configPath(string $path = ''): string
//        {
//            $base = __DIR__ . '/config';
//
//            return '' === $path
//                ? $base
//                : $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
//        }
//    }
//
//    // On remplace l'instance globale du container par notre faux Application
//    Container::setInstance(new PhpStanFakeApplication());
//}
