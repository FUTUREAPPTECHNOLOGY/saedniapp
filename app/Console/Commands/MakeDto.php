<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeDto extends Command
{
    protected $signature = 'make:dto {name : The name of the DTO class}';
    protected $description = 'Create a new DTO class';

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
            $this->error("DTO {$name} already exists!");
            return self::FAILURE;
        }

        $this->files->makeDirectory(dirname($path), 0755, true, true);
        $this->files->put($path, $this->buildClass($name));

        $this->info("DTO [{$path}] created successfully.");
        return self::SUCCESS;
    }

    private function getPath(string $name): string
    {
        return app_path('DTOs/' . str_replace('\\', '/', $name) . '.php');
    }

    private function buildClass(string $name): string
    {
        $parts = explode('/', $name);
        $className = array_pop($parts);
        $namespace = 'App\\DTOs' . (empty($parts) ? '' : '\\' . implode('\\', $parts));

        return <<<PHP
        <?php

        namespace {$namespace};

        use App\DTOs\BaseDTO;
        use Illuminate\Foundation\Http\FormRequest;

        final class {$className} extends BaseDTO
        {
            public function __construct(
                // public readonly string \$field,
            ) {}

            public static function fromRequest(FormRequest \$request): static
            {
                return new self(
                    // field: \$request->validated('field'),
                );
            }
        }
        PHP;
    }
}
