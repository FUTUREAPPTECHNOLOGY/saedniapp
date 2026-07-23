<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeAction extends Command
{
    protected $signature = 'make:action {name : The name of the action class}';
    protected $description = 'Create a new Action class';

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
            $this->error("Action {$name} already exists!");
            return self::FAILURE;
        }

        $this->files->makeDirectory(dirname($path), 0755, true, true);
        $this->files->put($path, $this->buildClass($name));

        $this->info("Action [{$path}] created successfully.");
        return self::SUCCESS;
    }

    private function getPath(string $name): string
    {
        return app_path('Actions/' . str_replace('\\', '/', $name) . '.php');
    }

    private function buildClass(string $name): string
    {
        $parts = explode('/', $name);
        $className = array_pop($parts);
        $namespace = 'App\\Actions' . (empty($parts) ? '' : '\\' . implode('\\', $parts));

        return <<<PHP
        <?php

        namespace {$namespace};

        class {$className}
        {
            /**
             * Execute the action.
             */
            public function execute(): void
            {
                //
            }
        }
        PHP;
    }
}
