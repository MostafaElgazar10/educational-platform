<?php

namespace App\Console\Commands;

use App\Models\BookFile;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MoveBookFilesToPrivateStorage extends Command
{
    protected $signature = 'books:secure-files';

    protected $description = 'Move existing public book PDFs to private application storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $moved = 0;
        $failed = false;

        BookFile::query()->orderBy('id')->chunkById(100, function ($files) use ($public, $private, &$moved, &$failed): void {
            foreach ($files as $bookFile) {
                $path = $bookFile->file_path;
                $hasPublic = $public->exists($path);
                $hasPrivate = $private->exists($path);

                if ($hasPrivate && $hasPublic) {
                    if ($this->checksum($private, $path) !== $this->checksum($public, $path)) {
                        $this->error("Conflicting copies; neither was deleted for book_file #{$bookFile->id}: {$path}");
                        $failed = true;
                        continue;
                    }

                    if (! $public->delete($path) || $public->exists($path)) {
                        $this->error("Unable to remove verified public copy for book_file #{$bookFile->id}: {$path}");
                        $failed = true;
                    }

                    continue;
                }

                if ($hasPrivate) {
                    continue;
                }

                if (! $hasPublic) {
                    $this->error("Missing PDF on both disks for book_file #{$bookFile->id}: {$path}");
                    $failed = true;
                    continue;
                }

                $stream = $public->readStream($path);

                if (! is_resource($stream)) {
                    $this->error("Unable to read public book file: {$path}");
                    $failed = true;
                    continue;
                }

                try {
                    $stored = $private->writeStream($path, $stream);
                } finally {
                    fclose($stream);
                }

                if (! $stored || ! $private->exists($path)
                    || $this->checksum($private, $path) !== $this->checksum($public, $path)) {
                    $private->delete($path);
                    $this->error("Private copy verification failed; public copy was preserved: {$path}");
                    $failed = true;
                    continue;
                }

                if (! $public->delete($path) || $public->exists($path)) {
                    $this->error("Private copy verified, but public copy could not be removed: {$path}");
                    $failed = true;
                    continue;
                }

                $moved++;
            }
        });

        $this->info("Secured {$moved} existing book PDF file(s).");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function checksum(FilesystemAdapter $disk, string $path): string
    {
        $stream = $disk->readStream($path);

        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read book PDF for checksum: {$path}");
        }

        try {
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);

            return hash_final($context);
        } finally {
            fclose($stream);
        }
    }
}
