<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeEnum extends Command
{
    protected $signature = 'make:enum {name : The name of the enum} {--string : Use string-backed enum} {--int : Use int-backed enum}';
    protected $description = 'Create a new Enum class';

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
            $this->error("Enum {$name} already exists!");
            return self::FAILURE;
        }

        $this->files->makeDirectory(dirname($path), 0755, true, true);
        $this->files->put($path, $this->buildClass($name));

        $this->info("Enum [{$path}] created successfully.");
        return self::SUCCESS;
    }

    private function getPath(string $name): string
    {
        return app_path('Enums/' . str_replace('\\', '/', $name) . '.php');
    }

    private function buildClass(string $name): string
    {
        $parts = explode('/', $name);
        $className = array_pop($parts);
        $namespace = 'App\\Enums' . (empty($parts) ? '' : '\\' . implode('\\', $parts));

        $backed = $this->option('int') ? ': int' : ': string';

        return <<<PHP
        <?php

        namespace {$namespace};

        enum {$className}{$backed}
        {
            case EXAMPLE = 'example';

            public function label(): string
            {
                return match(\$this) {
                    self::EXAMPLE => 'Example',
                };
            }

            public static function values(): array
            {
                return array_column(self::cases(), 'value');
            }
        }
        PHP;
    }
}
