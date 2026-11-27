<?php

namespace App\Console\Commands;

use App\Enums\ImageAspectRatioEnum;
use App\Models\Article;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('articles:backfill-image-aspect-ratios {--dry-run : Report what would change without saving}')]
#[Description('Set 16x9 as the aspect_ratio of article body images blocks that have none (all images uploaded before ratios existed are 16:9)')]
class BackfillImageAspectRatios extends Command
{
    private int $updatedBlocks = 0;

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        Article::withTrashed()->lazyById()->each(function (Article $article) use ($isDryRun): void {
            if ($this->backfillArticle($article) && ! $isDryRun) {
                // Only the body content changes: skip observers (image regeneration), slugs and timestamps.
                $article->timestamps = false;
                $article->saveQuietly();
            }
        });

        $this->info(sprintf(
            '%s %d images block(s).',
            $isDryRun ? '[dry run] Would update' : 'Updated',
            $this->updatedBlocks,
        ));

        return self::SUCCESS;
    }

    /**
     * Set the default ratio on every images block without one, across all content translations.
     * Returns whether anything changed.
     */
    private function backfillArticle(Article $article): bool
    {
        $hasChanges = false;

        foreach ($article->getTranslations('content') as $locale => $rows) {
            $rows = is_array($rows) ? $rows : json_decode((string) $rows, true);

            if (! is_array($rows)) {
                continue;
            }

            $hasLocaleChanges = false;

            foreach ($rows as $blockIndex => $row) {
                if (! is_array($row) || ($row['type'] ?? null) !== 'images' || ! empty($row['aspect_ratio'])) {
                    continue;
                }

                $rows[$blockIndex]['aspect_ratio'] = ImageAspectRatioEnum::default()->value;
                $hasLocaleChanges = true;
                $this->updatedBlocks++;
            }

            if ($hasLocaleChanges) {
                $article->setTranslation('content', $locale, $rows);
                $hasChanges = true;
            }
        }

        return $hasChanges;
    }
}
