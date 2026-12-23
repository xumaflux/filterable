<?php

declare(strict_types=1);

namespace Xumaflux\Filterable\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputOption;

class MakeFilter extends GeneratorCommand
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'make:filter';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new filter class';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'Filter';

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub(): string
    {
        $model = $this->option('model');

        return is_string($model) && $model !== ''
            ? __DIR__ . '/../../stubs/filter.model.stub'
            : __DIR__ . '/../../stubs/filter.stub';
    }

    /**
     * Get the default namespace for the class.
     *
     * @param string $rootNamespace
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace . '\\Http\\Filters';
    }

    /**
     * Build the class with the given name.
     *
     * @param string $name
     * @return string
     *
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function buildClass($name): string
    {
        $class = parent::buildClass($name);
        $model = $this->option('model');

        return is_string($model) ? $this->replaceModel($class, $model) : $class;
    }

    /**
     * Replace the model for the given stub.
     *
     * @param string $stub
     * @param string $model
     * @return string
     */
    protected function replaceModel(string $stub, string $model): string
    {
        return str_replace('{{ namespacedModel }}', $this->qualifyModel($model), $stub);
    }

    /**
     * Get the console command options.
     *
     * @return list<\Symfony\Component\Console\Input\InputOption>
     */
    protected function getOptions(): array
    {
        return [
            new InputOption('force', 'f', InputOption::VALUE_NONE, 'Create the class even if it already exists'),
            new InputOption('model', 'm', InputOption::VALUE_OPTIONAL, 'The model that the filter applies to'),
        ];
    }
}
