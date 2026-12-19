<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_only_lists_published_products_with_active_variants(): void
    {
        $category = $this->makeCategory();
        $publicProduct = $this->makePublishedProduct('Desk Lamp', 'desk-lamp', $category);
        $publicProduct->variants()->create([
            'sku' => 'LAMP-01',
            'price' => '1250.50',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->makePublishedProduct('No SKU Yet', 'no-sku', $category);
        $draft = $this->makePublishedProduct('Draft Item', 'draft-item', $category);
        $draft->forceFill(['status' => 'draft'])->save();
        $draft->variants()->create([
            'sku' => 'DRAFT-01',
            'price' => '99.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Desk Lamp')
            ->assertSee('BDT 1250.50')
            ->assertDontSee('No SKU Yet')
            ->assertDontSee('Draft Item');
    }

    public function test_home_page_filters_by_search_and_active_category(): void
    {
        $category = $this->makeCategory();
        $matching = $this->makePublishedProduct('Wireless Keyboard', 'wireless-keyboard', $category);
        $matching->variants()->create([
            'sku' => 'KEYBOARD-01',
            'price' => '2500.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $other = $this->makePublishedProduct('Desk Lamp', 'desk-lamp');
        $other->variants()->create([
            'sku' => 'LAMP-01',
            'price' => '1250.50',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->get(route('home', ['q' => 'Keyboard']))
            ->assertOk()
            ->assertSee('Wireless Keyboard')
            ->assertDontSee('Desk Lamp');

        $this->get(route('home', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('Wireless Keyboard')
            ->assertDontSee('Desk Lamp');
    }

    public function test_home_page_explains_categories_and_the_checkout_quote(): void
    {
        $category = $this->makeCategory();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($category->name)
            ->assertSee('Explore products in this collection.')
            ->assertSee('Know what to expect')
            ->assertSee('It is not an order and does not take payment.');
    }

    public function test_fictional_demo_notice_is_shown_only_in_local_environment(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Local demo preview')
            ->assertSee('Demo catalog, pricing, VAT and shipping data may be fictional.');

        $this->app->detectEnvironment(fn (): string => 'testing');
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Local demo preview');
    }

    public function test_generated_asset_urls_are_host_relative(): void
    {
        $this->withServerVariables(['HTTP_HOST' => 'untrusted.example'])
            ->get('/')
            ->assertOk()
            ->assertSee('href="/build/assets/app-', false)
            ->assertDontSee('untrusted.example', false);
    }

    public function test_storefront_automatically_selects_navigation_mode_for_device(): void
    {
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('data-storefront-header', false)
            ->assertSee('data-storefront-mobile-navigation', false)
            ->assertDontSee('data-navigation-mode-toggle', false)
            ->assertSee('pointer: coarse', false)
            ->assertSee('mobileUserAgent', false)
            ->assertSee('storefront-nav-icon', false)
            ->assertSee('href="'.route('home').'" aria-label="Home"', false)
            ->assertSee('aria-label="Shop"', false)
            ->assertSee('aria-label="Cart"', false)
            ->assertSee('aria-label="Track order"', false);

        $this->assertCurrentMobileNavigationLink($response, 'Home', route('home'));
    }

    public function test_navigation_marks_the_current_cart_page(): void
    {
        $response = $this->get(route('cart.index'));
        $response
            ->assertOk()
            ->assertSee('href="'.route('cart.index').'" aria-label="Cart"', false);

        $this->assertCurrentMobileNavigationLink($response, 'Cart', route('cart.index'));
    }

    public function test_guest_navigation_combines_login_and_registration_in_account_menus(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-account-menu', false)
            ->assertSee('storefront-account-menu__trigger--desktop', false)
            ->assertSee('storefront-account-menu__trigger--mobile', false)
            ->assertSee('aria-label="Log in or sign up"', false)
            ->assertSee('storefront-account-menu__icon', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('<div class="storefront-account-menu__options">', false);
    }

    public function test_storefront_layout_exposes_skip_navigation_and_main_landmark(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Skip to main content')
            ->assertSee('href="#main-content"', false)
            ->assertSee('<main id="main-content" tabindex="-1">', false);
    }

    public function test_product_detail_only_exposes_active_product_variants_and_prices(): void
    {
        $product = $this->makePublishedProduct('Insulated Bottle', 'insulated-bottle');
        $product->variants()->create([
            'sku' => 'BOTTLE-500',
            'price' => '800.25',
            'currency' => 'BDT',
            'is_active' => true,
        ])->options()->create([
            'name' => 'capacity',
            'value' => '500 ml',
        ]);
        $product->variants()->create([
            'sku' => 'BOTTLE-OLD',
            'price' => '1.00',
            'currency' => 'BDT',
            'is_active' => false,
        ]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('BOTTLE-500')
            ->assertSee('500 ml')
            ->assertSee('BDT 800.25')
            ->assertDontSee('BOTTLE-OLD')
            ->assertDontSee('BDT 1.00');
    }

    public function test_draft_products_and_products_without_active_variants_return_not_found(): void
    {
        $draft = $this->makePublishedProduct('Unpublished', 'unpublished');
        $draft->forceFill(['status' => 'draft'])->save();

        $unavailable = $this->makePublishedProduct('Unavailable', 'unavailable');
        $unavailable->variants()->create([
            'sku' => 'UNAVAILABLE-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => false,
        ]);

        $this->get(route('storefront.products.show', $draft->slug))->assertNotFound();
        $this->get(route('storefront.products.show', $unavailable->slug))->assertNotFound();
    }

    public function test_product_content_is_escaped_in_public_html(): void
    {
        $product = $this->makePublishedProduct('<script>alert("x")</script>', 'safe-product');
        $product->forceFill(['description' => '<img src=x onerror=alert(1)>'])->save();
        $product->variants()->create([
            'sku' => 'SAFE-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $response = $this->get(route('storefront.products.show', $product->slug))->assertOk();

        $response->assertDontSee('<script>alert("x")</script>', false)
            ->assertDontSee('<img src=x onerror=', false)
            ->assertSee('&lt;script&gt;', false);
    }

    private function assertCurrentMobileNavigationLink(TestResponse $response, string $label, string $url): void
    {
        $document = new \DOMDocument;
        $this->assertTrue($document->loadHTML(
            $response->getContent(),
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        ));

        $links = (new \DOMXPath($document))->query(
            '//nav[@data-storefront-mobile-navigation]/a[@aria-label="'.$label.'"]',
        );

        if ($links === false || $links->length !== 1) {
            $this->fail("Expected one mobile navigation link labelled {$label}.");
        }

        $link = $links->item(0);
        $this->assertInstanceOf(\DOMElement::class, $link);
        $this->assertSame($url, $link->getAttribute('href'));
        $this->assertSame('page', $link->getAttribute('aria-current'));
    }

    private function makeCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);
    }

    private function makePublishedProduct(
        string $name,
        string $slug,
        ?Category $category = null,
    ): Product {
        $product = Product::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => 'A useful product.',
            'status' => 'active',
            'brand_id' => Brand::query()->create([
                'name' => 'Test Brand '.uniqid(),
                'slug' => 'test-brand-'.uniqid(),
                'is_active' => true,
            ])->id,
        ]);

        if ($category !== null) {
            $product->categories()->attach($category);
        }

        return $product;
    }
}
