<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackfillMaterialSizesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'materials:backfill-sizes
                            {--chunk=200 : Number of materials to inspect per batch}
                            {--dry-run : Report counts without updating the database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill missing file_size_bytes for legacy non-video materials in bounded chunks.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $chunkSize = max(1, min(1000, (int) $this->option('chunk')));
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');

        $scanned = 0;
        $updated = 0;
        $missing = 0;

        DB::table('materiales')
            ->select(['id', 'file_path'])
            ->whereNotIn('file_type', ['youtube_video', 'bunny_video'])
            ->whereNull('file_size_bytes')
            ->orderBy('id')
            ->chunkById($chunkSize, function ($materials) use ($disk, $dryRun, &$scanned, &$updated, &$missing): void {
                $sizesToUpdate = [];

                foreach ($materials as $material) {
                    $scanned++;

                    if (! empty($material->file_path) && $disk->exists($material->file_path)) {
                        $sizesToUpdate[(int) $material->id] = (int) $disk->size($material->file_path);
                    } else {
                        $missing++;
                    }
                }

                if (! empty($sizesToUpdate)) {
                    if (! $dryRun) {
                        $cases = [];
                        $bindings = [];
                        foreach ($sizesToUpdate as $id => $size) {
                            $cases[] = 'WHEN ? THEN ?';
                            $bindings[] = $id;
                            $bindings[] = $size;
                        }
                        $ids = array_keys($sizesToUpdate);
                        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
                        $caseSql = 'CASE id ' . implode(' ', $cases) . ' END';

                        DB::update(
                            "UPDATE materiales SET file_size_bytes = {$caseSql} WHERE id IN ({$placeholders})",
                            array_merge($bindings, $ids)
                        );
                    }

                    $updated += count($sizesToUpdate);
                }
            });

        $mode = $dryRun ? '[DRY RUN] ' : '';
        $this->info("{$mode}Scanned: {$scanned}, Updated: {$updated}, Missing on disk: {$missing}");

        return self::SUCCESS;
    }
}
