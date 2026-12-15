<?php

namespace App\Console\Commands;

use App\Support\HtmlText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Turns the fields tktask kept as HTML into plain text, in a database imported before the import did
 * that itself. Rows keep their times, so the next import still knows them for tktask's.
 */
class HtmlToText extends Command
{
    protected $signature = 'tkcrm:html-to-text {--dry-run : Say what would change, and change nothing}';

    protected $description = "Make plain text of the fields tktask's editor kept as HTML";

    /** The fields tktask's editor wrote, as table => column. */
    public const FIELDS = [
        'companies' => 'notes',
        'products' => 'description',
        'projects' => 'description',
        'invoices' => 'notes',
        'tasks' => 'comments',
        'task_logs' => 'comment',
    ];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $total = 0;

        DB::transaction(function () use ($dry, &$total) {
            foreach (self::FIELDS as $table => $column) {
                $rows = DB::table($table)->where($column, 'like', '%<%>%')->pluck($column, 'id')
                    ->filter(fn (string $value) => HtmlText::isHtml($value));

                foreach ($rows as $id => $value) {
                    $text = HtmlText::toPlain($value);
                    if (! $dry) {
                        // The query builder, not the model, so updated_at stays as it was.
                        DB::table($table)->where('id', $id)->update([$column => $text === '' ? null : $text]);
                    }
                }

                if ($rows->isNotEmpty()) {
                    $this->line("{$table}.{$column}: {$rows->count()}");
                }
                $total += $rows->count();
            }
        });

        $fields = $total === 1 ? '1 field' : "{$total} fields";
        match (true) {
            $total === 0 => $this->components->info('No field holds HTML.'),
            $dry => $this->components->info("{$fields} would be made plain text. Nothing was changed."),
            default => $this->components->info("{$fields} made plain text."),
        };

        return self::SUCCESS;
    }
}
