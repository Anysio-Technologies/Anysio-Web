<?php

namespace App\Console\Commands;

use App\Services\Hub\HubException;
use App\Services\Sites\Prepared\PreparedCustomerCatalog;
use App\Services\Sites\Prepared\PreparedPictures;
use App\Services\Sites\Prepared\PreparedWebsites;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Sleep;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Creates the account and draft website of every business in database/customers. Nothing is published or emailed. */
class PrepareCustomers extends Command
{
    /** Hub allows 120 calls a minute; when they are used up, wait for the next minute instead of failing. */
    private const WAIT_SECONDS = 20;

    private const MAX_WAITS = 4;

    protected $signature = 'sites:prepare-customers
        {customer?* : Only these businesses, e.g. sarah-guest-house}
        {--check : Only check the files; do not contact Hub or save anything}
        {--refresh : Put the prepared draft back on websites that exist. Changes made in their editor are lost}';

    protected $description = 'Create the account and draft website of the businesses Anysio prepared';

    public function handle(PreparedCustomerCatalog $catalog, PreparedWebsites $websites, PreparedPictures $pictures): int
    {
        $keys = $this->argument('customer') ?: $catalog->keys();
        if ($this->option('refresh') && ! $this->option('check')
            && ! $this->confirm('This replaces the drafts of '.count($keys).' website(s). Changes made in the editor are lost. Continue?', $this->option('no-interaction'))) {
            return self::FAILURE;
        }

        $results = [];
        $failed = 0;
        foreach ($keys as $key) {
            try {
                $customer = $catalog->find($key);
                if ($missing = $pictures->missing($customer)) {
                    $this->warn("{$customer->name}: ".count($missing).' picture(s) are not on this computer and are left out.');
                }
                if ($this->option('check')) {
                    $websites->page($customer);
                    $results[] = 'checked';

                    continue;
                }
                $results[] = $result = $this->patiently(fn () => $websites->import($customer, (bool) $this->option('refresh')));
                $this->line("{$customer->name}: {$result}");
            } catch (ValidationException $e) {
                $failed++;
                $this->error("{$key}: ".collect(Arr::dot($e->errors()))->map(fn ($message, $field) => "{$field} {$message}")->implode(' | '));
            } catch (HubException|InvalidArgumentException $e) {
                $failed++;
                $this->error("{$key}: {$e->getMessage()}");
            }
        }

        $summary = collect($results)->countBy()->map(fn (int $count, string $result) => "{$count} {$result}")->implode(', ');
        $this->info(($summary ?: 'Nothing done').($failed ? ", {$failed} failed. Run the command again after fixing them." : '.'));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function patiently(callable $import): string
    {
        for ($waits = 0; ; $waits++) {
            try {
                return $import();
            } catch (HubException $e) {
                if ($e->getCode() !== 429 || $waits >= self::MAX_WAITS) {
                    throw $e;
                }
                $this->line('Hub asks to slow down, waiting '.self::WAIT_SECONDS.' seconds...');
                Sleep::for(self::WAIT_SECONDS)->seconds();
            }
        }
    }
}
