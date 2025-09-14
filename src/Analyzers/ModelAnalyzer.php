<?php

namespace Aseeb\DbDocs\Analyzers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;

class ModelAnalyzer
{
    public function analyze(): array
    {
        $models = [];
        $path = app_path('Models');

        if (!is_dir($path)) {
            return [];
        }

        $finder = new Finder();
        $files = $finder->files()->in($path)->name('*.php');
        $baseNamespace = app()->getNamespace();

        foreach ($files as $file) {
            $class = $baseNamespace . str_replace(
                ['/', '.php'],
                ['\\', ''],
                Str::after($file->getRealPath(), app_path() . DIRECTORY_SEPARATOR)
            );

            if (class_exists($class)) {
                $reflection = new ReflectionClass($class);
                if ($reflection->isSubclassOf(Model::class) && !$reflection->isAbstract()) {
                    $modelInstance = new $class();
                    $models[$class] = [
                        'table'     => $modelInstance->getTable(),
                        'fillable'  => $modelInstance->getFillable(),
                        'hidden'    => $modelInstance->getHidden(),
                        'casts'     => $modelInstance->getCasts(),
                        'relations' => $this->getRelations($reflection, $modelInstance),
                    ];
                }
            }
        }

        return $models;
    }

    private function getRelations(ReflectionClass $reflection, Model $modelInstance): array
    {
        $relations = [];
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

        foreach ($methods as $method) {
            if ($method->getNumberOfParameters() > 0 ||
                !$method->getReturnType() ||
                !is_subclass_of($method->getReturnType()->getName(), Relation::class)) {
                continue;
            }

            try {
                $relation = $method->invoke($modelInstance);
                $relations[$method->getName()] = [
                    'type'          => class_basename($relation),
                    'related_model' => class_basename($relation->getRelated()),
                ];
            } catch (\Throwable $e) {
                // Skip methods that require parameters
            }
        }

        return $relations;
    }
}
