<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Actions\Storage\MoveMediaFile;
use App\Modules\Platform\Actions\Storage\QueueMediaMoves;
use App\Modules\Platform\Storage\MediaPlacement;
use App\Modules\Platform\Storage\StorageDriver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Description('Move uploaded media to the bucket (--to=s3) or back to this server (--to=local); safe to stop and run again')]
#[Signature('media:move {--to= : s3 or local} {--queue : Queue one job per item instead of moving here} {--keep : Leave the old copies in place}')]
final class MoveMediaCommand extends Command
{
    public function handle(MoveMediaFile $move, QueueMediaMoves $queue): int
    {
        $driver = StorageDriver::tryFrom((string) $this->option('to'));

        if (! $driver instanceof StorageDriver) {
            $this->components->error('Choose where to move: --to=s3 or --to=local.');

            return self::INVALID;
        }

        $disk = $driver->publicDisk();

        if (config('filesystems.disks.'.$disk) === null) {
            $this->components->error('No bucket is set up yet: fill in Settings → Storage first.');

            return self::FAILURE;
        }

        $keep = (bool) $this->option('keep');

        if ((bool) $this->option('queue')) {
            $this->components->info(sprintf('%d item(s) queued for the %s disk.', $queue->handle($driver, $keep), $disk));

            return self::SUCCESS;
        }

        $pending = MediaPlacement::misplaced($driver);
        $bar = $this->output->createProgressBar((clone $pending)->count());
        $failed = 0;

        $pending->chunkById(100, function (Collection $chunk) use ($move, $driver, $keep, $bar, &$failed): void {
            foreach ($chunk as $media) {
                if (! $media instanceof Media) {
                    continue;
                }

                try {
                    $move->handle($media, $driver, $keep);
                } catch (Throwable $error) {
                    $failed++;
                    $this->newLine();
                    $this->components->warn(sprintf('Media #%d: %s', $media->id, $error->getMessage()));
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();

        if ($failed > 0) {
            $this->components->error(sprintf('%d item(s) could not be moved; run the command again to retry them.', $failed));

            return self::FAILURE;
        }

        $this->components->info('Every item is on the '.$disk.' disk.');

        return self::SUCCESS;
    }
}
