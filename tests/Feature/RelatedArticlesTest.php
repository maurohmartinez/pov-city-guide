<?php

namespace Tests\Feature;

use App\Enums\VisibilityEnum;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RelatedArticlesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('articles');
    }

    public function test_lists_each_related_article_once_and_never_the_article_itself(): void
    {
        Category::factory()->create();
        Tag::factory()->create();
        $article = $this->publicArticle();
        $sharesCategoryAndTag = $this->publicArticle();

        $related = $article->related;

        $this->assertSame([$sharesCategoryAndTag->id], $related->pluck('id')->all());
    }

    public function test_lists_articles_sharing_only_a_category_or_only_a_tag(): void
    {
        Category::factory()->create();
        Tag::factory()->create();
        $article = $this->publicArticle();
        $sharesCategory = $this->publicArticle();
        $sharesCategory->tags()->detach();
        $sharesTag = $this->publicArticle();
        $sharesTag->categories()->detach();

        $related = $article->related;

        $this->assertEqualsCanonicalizing([$sharesCategory->id, $sharesTag->id], $related->pluck('id')->all());
    }

    public function test_excludes_unrelated_and_private_articles(): void
    {
        Category::factory()->create();
        Tag::factory()->create();
        $article = $this->publicArticle();
        $unrelated = $this->publicArticle();
        $unrelated->categories()->detach();
        $unrelated->tags()->detach();
        Article::factory()->create(['visibility' => VisibilityEnum::PRIVATE]);

        $related = $article->related;

        $this->assertTrue($related->isEmpty());
    }

    public function test_lists_at_most_ten_articles(): void
    {
        Category::factory()->create();
        $article = $this->publicArticle();
        Article::factory()->count(11)->create(['visibility' => VisibilityEnum::PUBLIC]);

        $related = $article->related;

        $this->assertCount(10, $related);
    }

    public function test_article_page_hides_the_related_section_when_nothing_is_related(): void
    {
        $article = $this->publicArticle();

        $response = $this->get(route('article', $article));

        $response->assertOk();
        $response->assertDontSee(__('common.you_might_also_be_intered_in'));
    }

    private function publicArticle(): Article
    {
        return Article::factory()->create(['visibility' => VisibilityEnum::PUBLIC]);
    }
}
