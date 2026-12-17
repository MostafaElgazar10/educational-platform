<?php

namespace App\Console\Commands;

use App\Models\BookFile;
use Illuminate\Console\Command;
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

        BookFile::query()->orderBy('id')->chunkById(100, function ($files) use ($public, $private, &$moved): void {
            foreach ($files as $bookFile) {
                $path = $bookFile->file_path;

                if ($private->exists($path)) {
                    if ($public->exists($path)) {
                        $public->delete($path);
                    }

                    continue;
                }

                if (! $public->exists($path)) {
                    $this->warn("Missing file for book_file #{$bookFile->id}: {$path}");
                    continue;
                }

                $stream = $public->readStream($path);

                if (! is_resource($stream)) {
                    throw new RuntimeException("Unable to read public book file: {$path}");
                }

                try {
                    $stored = $private->writeStream($path, $stream);
                } finally {
                    fclose($stream);
                }

                if (! $stored || ! $private->exists($path)) {
                    throw new RuntimeException("Unable to write private book file: {$path}");
                }

                $public->delete($path);
                $moved++;
            }
        });

        $this->info("Secured {$moved} existing book PDF file(s).");

        return self::SUCCESS;
    }
}
