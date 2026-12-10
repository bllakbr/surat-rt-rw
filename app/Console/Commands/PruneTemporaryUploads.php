<?php

namespace App\Console\Commands;

use App\Services\TemporaryUploadManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('uploads:prune {--limit=100}')]
#[Description('Remove expired temporary uploads from object storage')]
class PruneTemporaryUploads extends Command
{
    public function handle(TemporaryUploadManager $uploads): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $deleted = $uploads->pruneExpired($limit);

        $this->info("Removed {$deleted} expired temporary upload(s).");

        return self::SUCCESS;
    }
}
