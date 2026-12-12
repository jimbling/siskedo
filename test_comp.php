<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simulate what happens when Livewire renders the component
// The key is whether NavigationComposer runs

// Check if navigation composer is registered
$composers = $app->make(\Illuminate\View\View::class)->getComposers();
echo "Registered view composers:\n";
foreach ($composers as $name => $composer) {
    echo "  - $name\n";
}

// Check if layouts.app has a composer
$view = $app->make(\Illuminate\View\View::class);
$factory = $view->getFactory();
echo "\nView factory composers:\n";
$factoryComposers = $factory->getComposers();
foreach ($factoryComposers as $name => $composer) {
    echo "  - $name\n";
}
