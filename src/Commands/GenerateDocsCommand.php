<?php

namespace Aseeb\DbDocs\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Aseeb\DbDocs\Analyzers\ModelAnalyzer;
use Aseeb\DbDocs\Analyzers\SchemaAnalyzer;
use Aseeb\DbDocs\Generators\MarkdownGenerator;

class GenerateDocsCommand extends Command
{
    protected $signature = 'db:docs {--export=markdown : The output format (markdown, html, json)}';
    protected $description = 'Generate documentation for your database schema and Eloquent models.';

    public function handle(SchemaAnalyzer $schemaAnalyzer, ModelAnalyzer $modelAnalyzer): int
    {
        $this->info('Analyzing database schema...');
        $schemaData = $schemaAnalyzer->analyze();
        $this->info('Schema analysis complete.');

        $this->info('Analyzing Eloquent models...');
        $modelData = $modelAnalyzer->analyze();
        $this->info('Model analysis complete.');
        
        $this->info('Generating documentation...');

        $generator = new MarkdownGenerator();
        $output = $generator->generate($schemaData, $modelData);
        
        $path = base_path('docs');
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }

        File::put($path . '/db.md', $output);
        
        $this->info('Documentation generated successfully at `docs/db.md`!');
        return self::SUCCESS;
    }
}
