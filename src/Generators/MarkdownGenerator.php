<?php

namespace Aseeb\DbDocs\Generators;

class MarkdownGenerator
{
    public function generate(array $schema, array $models): string
    {
        $markdown = "# Database & Model Documentation\n\n";
        $markdown .= $this->generateModelSection($models);
        $markdown .= $this->generateSchemaSection($schema);
        $markdown .= $this->generateMermaidDiagram($models);
        return $markdown;
    }

    private function generateModelSection(array $models): string
    {
        $content = "## Eloquent Models\n\n";
        foreach ($models as $class => $details) {
            $content .= "### `{$class}`\n\n";
            $content .= "- **Table:** `{$details['table']}`\n";
            if (!empty($details['fillable'])) {
                $content .= "- **Fillable:** `" . implode('`, `', $details['fillable']) . "`\n";
            }
            if (!empty($details['hidden'])) {
                $content .= "- **Hidden:** `" . implode('`, `', $details['hidden']) . "`\n";
            }
            if (!empty($details['casts'])) {
                $casts = array_map(fn($k, $v) => "{$k} → {$v}", array_keys($details['casts']), $details['casts']);
                $content .= "- **Casts:** `" . implode('`, `', $casts) . "`\n";
            }

            if (!empty($details['relations'])) {
                $content .= "- **Relations:**\n";
                foreach ($details['relations'] as $name => $relation) {
                    $content .= "  - `{$name}()`: {$relation['type']} (`{$relation['related_model']}`)\n";
                }
            }
            $content .= "\n---\n\n";
        }
        return $content;
    }

    private function generateSchemaSection(array $schema): string
    {
        $content = "## Database Schema\n\n";
        foreach ($schema as $tableName => $details) {
            $content .= "### Table: `{$tableName}`\n\n";
            $content .= "| Column | Type | Nullable | Default | Comment |\n";
            $content .= "|---|---|---|---|---|\n";
            foreach ($details['columns'] as $column) {
                $content .= "| `{$column['name']}` | {$column['type']} | " .
                    ($column['nullable'] ? '✅' : '❌') .
                    " | `" . ($column['default'] ?? '') . "` | {$column['comment']} |\n";
            }
            $content .= "\n";
        }
        return $content;
    }

    private function generateMermaidDiagram(array $models): string
    {
        $content = "## Relationship Diagram\n\n```mermaid\n";
        $content .= "erDiagram\n";

        foreach ($models as $class => $details) {
            $modelName = class_basename($class);
            foreach ($details['relations'] as $relation) {
                $relatedModelName = $relation['related_model'];
                $type = $relation['type'];

                $line = match ($type) {
                    'HasOne' => '||--o|',
                    'HasMany' => '||--o{',
                    'BelongsTo' => '}o--||',
                    'BelongsToMany' => '}o--o{',
                    default => '--',
                };

                $content .= "    {$modelName} {$line} {$relatedModelName} : \"{$relation['type']}\"\n";
            }
        }

        $content .= "```\n";
        return $content;
    }
}
