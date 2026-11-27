<?php

namespace Tests\Feature;

use App\Enums\VisibilityEnum;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BackfillImageAspectRatiosTest extends TestCase
{
    use RefreshDatabase;

    private const string COMMAND = 'articles:backfill-image-aspect-ratios';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_it_sets_16x9_on_images_blocks_without_a_ratio_in_every_locale(): void
    {
        $text = ['type' => 'text', 'size' => '12', 'value' => '<p>hi</p>'];

        $article = $this->article([
            'en' => [$this->imagesBlock(['a.jpg', 'b.jpg']), $text, $this->imagesBlock([])],
            'ro' => [$this->imagesBlock(['a.jpg'])],
        ]);
        $updatedAt = $article->updated_at;
        $this->travel(1)->hour();

        $this->artisan(self::COMMAND)
            ->expectsOutputToContain('Updated 3 images block(s).')
            ->assertSuccessful();

        $article->refresh();
        $this->assertSame(
            [$this->imagesBlock(['a.jpg', 'b.jpg'], '16x9'), $text, $this->imagesBlock([], '16x9')],
            $article->getTranslation('content', 'en'),
        );
        $this->assertSame([$this->imagesBlock(['a.jpg'], '16x9')], $article->getTranslation('content', 'ro'));
        $this->assertTrue($updatedAt->equalTo($article->updated_at));
    }

    public function test_it_keeps_ratios_that_are_already_set(): void
    {
        $block = $this->imagesBlock(['a.jpg'], '1x1');

        $article = $this->article(['en' => [$block]]);

        $this->artisan(self::COMMAND)
            ->expectsOutputToContain('Updated 0 images block(s).')
            ->assertSuccessful();

        $this->assertSame([$block], $article->fresh()->getTranslation('content', 'en'));
    }

    public function test_dry_run_reports_without_saving(): void
    {
        $block = $this->imagesBlock(['a.jpg']);

        $article = $this->article(['en' => [$block]]);

        $this->artisan(self::COMMAND, ['--dry-run' => true])
            ->expectsOutputToContain('[dry run] Would update 1 images block(s).')
            ->assertSuccessful();

        $this->assertSame([$block], $article->fresh()->getTranslation('content', 'en'));
    }

    /**
     * @param  list<string>  $paths
     * @return array<string, mixed>
     */
    private function imagesBlock(array $paths, ?string $aspectRatio = null): array
    {
        $block = ['type' => 'images', 'size' => '12', 'value' => $paths];

        if ($aspectRatio !== null) {
            $block['aspect_ratio'] = $aspectRatio;
        }

        return $block;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $contentByLocale
     */
    private function article(array $contentByLocale): Article
    {
        $article = new Article([
            'title' => 'Test',
            'slug' => 'test-'.uniqid(),
            'description' => 'Test description',
            'visibility' => VisibilityEnum::PRIVATE,
        ]);
        $article->image = 'sample.jpg';

        foreach ($contentByLocale as $locale => $rows) {
            $article->setTranslation('content', $locale, $rows);
        }

        $article->save();

        return $article;
    }
}
