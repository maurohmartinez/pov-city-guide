<?php

namespace Tests\Feature;

use App\Enums\VisibilityEnum;
use App\Models\Article;
use App\Models\Category;
use App\Services\SettingService;
use Backpack\Settings\app\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdsenseTest extends TestCase
{
    use RefreshDatabase;

    private const string HOME_SECTIONS_SLOT = '1111111111';

    private const string RELATED_ARTICLES_SLOT = '2222222222';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('articles');
    }

    public function test_ads_txt_returns_404_when_adsense_is_not_configured(): void
    {
        config(['services.adsense.client' => null]);

        $this->get(route('ads-txt'))->assertNotFound();
    }

    public function test_ads_txt_lists_the_publisher_id(): void
    {
        config(['services.adsense.client' => 'ca-pub-1234567890']);

        $response = $this->get(route('ads-txt'));

        $response->assertOk();
        $this->assertSame("google.com, pub-1234567890, DIRECT, f08c47fec0942fa0\n", $response->getContent());
    }

    public static function homepageSectionLayouts(): array
    {
        return [
            'small cards carousel' => ['cards-sm-carousel'],
            'medium cards carousel' => ['cards-md-carousel'],
            'large cards' => ['cards-lg'],
        ];
    }

    #[DataProvider('homepageSectionLayouts')]
    public function test_homepage_section_renders_an_ad_after_every_fourth_article(string $layoutType): void
    {
        $this->configureAdsense();
        $this->createHomepageSection($layoutType);

        $response = $this->get(route('home'));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'data-ad-slot="'.self::HOME_SECTIONS_SLOT.'"'));
    }

    #[DataProvider('homepageSectionLayouts')]
    public function test_homepage_section_renders_no_empty_ad_slot_when_the_ad_slot_id_is_not_set(string $layoutType): void
    {
        $this->configureAdsense();
        config(['services.adsense.placements.home_sections.slot' => null]);
        $this->createHomepageSection($layoutType);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('ad-slot');
    }

    public function test_homepage_renders_no_ads_or_cookie_settings_link_when_adsense_is_not_configured(): void
    {
        config(['services.adsense.client' => null]);
        $this->createHomepageSection('cards-sm-carousel');

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('adsbygoogle');
        $response->assertDontSee('showRevocationMessage');
    }

    public function test_footer_renders_cookie_settings_link_when_adsense_is_configured(): void
    {
        $this->configureAdsense();

        $response = $this->get(route('cookie-policy'));

        $response->assertOk();
        $response->assertSee('showRevocationMessage');
    }

    public function test_related_articles_render_an_ad_after_every_fourth_article(): void
    {
        $this->configureAdsense();
        Category::factory()->create();
        $article = Article::factory()->create(['slug' => 'viewed-article', 'visibility' => VisibilityEnum::PUBLIC]);
        Article::factory()->count(5)->create(['visibility' => VisibilityEnum::PUBLIC]);

        $response = $this->get(route('article', $article));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'data-ad-slot="'.self::RELATED_ARTICLES_SLOT.'"'));
    }

    private function createHomepageSection(string $layoutType): void
    {
        $category = Category::factory()->create();
        Article::factory()->count(5)->create(['visibility' => VisibilityEnum::PUBLIC]);
        Setting::query()
            ->where('key', SettingService::HOMEPAGE_SECTIONS)
            ->update(['value' => json_encode([['category_id' => $category->id, 'layout_type' => $layoutType]])]);
    }

    private function configureAdsense(): void
    {
        config([
            'services.adsense.client' => 'ca-pub-1234567890',
            'services.adsense.placements.home_sections' => ['slot' => self::HOME_SECTIONS_SLOT, 'every' => 4],
            'services.adsense.placements.related_articles' => ['slot' => self::RELATED_ARTICLES_SLOT, 'every' => 4],
        ]);
    }
}
