<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeService extends Command
{
    protected $signature = 'make:service {name : The name of the service class}';
    protected $description = 'Create a new Service class';

    public function __construct(
        private readonly Filesystem $files
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = $this->argument('name');
        $path = $this->getPath($name);

        if ($this->files->exists($path)) {
            $this->error("Service {$name} already exists!");
            return self::FAILURE;
        }

        $this->files->makeDirectory(dirname($path), 0755, true, true);
        $this->files->put($path, $this->buildClass($name));

        $this->info("Service [{$path}] created successfully.");
        return self::SUCCESS;
    }

    private function getPath(string $name): string
    {
        return app_path('Services/' . str_replace('\\', '/', $name) . '.php');
    }

    private function buildClass(string $name): string
    {
        $parts = explode('/', $name);
        $className = array_pop($parts);
        $namespace = 'App\\Services' . (empty($parts) ? '' : '\\' . implode('\\', $parts));

        return <<<PHP
        <?php

        namespace {$namespace};

        class {$className}
        {
            //
        }
        PHP;
    }
}
