<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * tktask kept six fields as HTML from its editor. An import made before tkcrm turned them into text left
 * the markup in; this command turns it into the plain text tkcrm shows and prints.
 */
class ConvertHtmlTextCommandTest extends TestCase
{
    use RefreshDatabase;

    private const HTML = '<p>Ring <strong>Kim</strong> first.</p><p>Gate &amp; door</p>';

    private const TEXT = "Ring Kim first.\n\nGate & door";

    public function test_each_field_tktask_kept_as_html_becomes_plain_text_and_nothing_else_changes(): void
    {
        $company = Company::factory()->create(['notes' => self::HTML, 'address' => '<p>Not converted</p>']);
        $plain = Company::factory()->create(['notes' => "Pays < 30 days\nalways"]);
        $product = Product::factory()->create(['description' => self::HTML]);
        $project = Project::factory()->create(['description' => self::HTML]);
        $invoice = Invoice::factory()->issued()->create(['notes' => self::HTML]);
        $task = Task::factory()->create(['comments' => self::HTML]);
        $log = TaskLog::factory()->for($task)->create(['comment' => self::HTML]);
        $models = [$company, $plain, $product, $project, $invoice, $task, $log];

        // Imported rows keep tktask's times: they are how the next import tells them from tkcrm's own.
        $this->travel(1)->days();
        $times = array_map(fn ($model) => $model->fresh()->updated_at->toDateTimeString(), $models);

        $this->artisan('tkcrm:html-to-text')
            ->expectsOutputToContain('companies.notes: 1')
            ->expectsOutputToContain('task_logs.comment: 1')
            ->expectsOutputToContain('6 fields made plain text.')
            ->assertSuccessful();

        $this->assertSame(
            [self::TEXT, self::TEXT, self::TEXT, self::TEXT, self::TEXT, self::TEXT],
            [$company->fresh()->notes, $product->fresh()->description, $project->fresh()->description, $invoice->fresh()->notes, $task->fresh()->comments, $log->fresh()->comment],
        );
        $this->assertSame(['<p>Not converted</p>', "Pays < 30 days\nalways"], [$company->fresh()->address, $plain->fresh()->notes]);
        $this->assertSame($times, array_map(fn ($model) => $model->fresh()->updated_at->toDateTimeString(), $models));
    }

    public function test_a_dry_run_says_what_it_would_change_and_changes_nothing(): void
    {
        $task = Task::factory()->create(['comments' => self::HTML]);

        $this->artisan('tkcrm:html-to-text', ['--dry-run' => true])
            ->expectsOutputToContain('tasks.comments: 1')
            ->expectsOutputToContain('1 field would be made plain text. Nothing was changed.')
            ->assertSuccessful();

        $this->assertSame(self::HTML, $task->fresh()->comments);
    }

    public function test_a_second_run_finds_nothing(): void
    {
        Task::factory()->create(['comments' => self::HTML]);

        $this->artisan('tkcrm:html-to-text')->assertSuccessful();
        $this->artisan('tkcrm:html-to-text')->expectsOutputToContain('No field holds HTML.')->assertSuccessful();
    }
}
