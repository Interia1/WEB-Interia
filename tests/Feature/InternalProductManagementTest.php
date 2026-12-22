<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\CatalogCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternalProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_file_groups_support_uploads_links_hiding_and_removal(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->contentManager()->create());
        $product = Product::factory()->create();
        $url = route('internal.products.update', $product);
        $save = fn ($groups) => $this->put($url, ['attachments' => $groups] + $product->toArray());
        $catalog = route('eshop.catalog.index');
        $this->get($catalog)->assertSeeInOrder(['>Detail</a>', 'title="Bez príloh"'], false)->assertDontSee('class="shop-product-files"', false);
        $link = 'https://example.org/list.pdf';
        $save([
            'docs' => ['visible' => '1', 'links' => $link."\nhttps://example.org/katalog", 'uploads' => [UploadedFile::fake()->createWithContent('navod.pdf', "%PDF-1.4\n%%EOF")]],
            'model' => ['visible' => '1'],
        ])->assertSessionHasNoErrors();
        $files = $product->fresh()->file_groups['docs']['files'];
        $id = array_key_first(array_filter($files, fn ($file) => isset($file['path'])));
        $download = route('eshop.product.file', [$product, 'docs', $id], false);
        $this->get($catalog)->assertSeeInOrder(['>Detail</a>', 'shop-product-files', '<summary>Dokumentácia</summary>', 'href="'.$link.'" target="_blank"', 'href="'.$download.'" target="_blank"'], false)
            ->assertSeeInOrder(['data-file-pdf', '>list.pdf</a>', 'data-file-pdf', '>navod.pdf</a>'], false)
            ->assertSee('href="https://example.org/katalog" target="_blank"', false)->assertDontSee('data-file-site', false)
            ->assertDontSee('<summary>Model</summary>', false);
        $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $save(['docs' => ['visible' => '0']])->assertSessionHasNoErrors();
        $this->get($catalog)->assertSee('title="Bez príloh"', false)->assertDontSee($link)->assertDontSee('class="shop-product-files"', false);
        $this->get($download)->assertNotFound();
        $this->get(route('internal.products.edit', $product))->assertOk()->assertSee('navod.pdf');
        $save(['docs' => ['visible' => '1', 'remove' => [$id]]])->assertSessionHasNoErrors();
        $this->get($catalog)->assertSee($link)->assertDontSee('navod.pdf');
        Storage::disk('local')->assertMissing($files[$id]['path']);
    }

    public function test_product_gallery_uses_visible_photos_as_thumbnails_without_a_document_menu(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->contentManager()->create());
        $product = Product::factory()->create(['image_path' => null]);
        $save = fn ($gallery) => $this->put(route('internal.products.update', $product), [
            'attachments' => ['gallery' => $gallery],
        ] + $product->toArray());
        $photo = 'https://example.org/detail.jpg';
        $save(['visible' => 1, 'links' => $photo, 'uploads' => [
            UploadedFile::fake()->createWithContent('front.jpg', file_get_contents(public_path('images/home-hero-boards.jpg'))),
        ]])->assertSessionHasNoErrors();
        $files = $product->fresh()->file_groups['gallery']['files'];
        $upload = route('eshop.product.file', [$product, 'gallery', array_key_last($files)], false);
        $catalog = route('eshop.catalog.index');
        $this->get($catalog)->assertOk()->assertSee('data-product-image href="'.$photo.'"', false)
            ->assertSee('data-photos="'.e(json_encode([['url' => $photo, 'pdf' => false], ['url' => $upload, 'pdf' => false]])).'"', false)
            ->assertDontSee('class="shop-product-files"', false);
        $this->get($upload)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $save(['visible' => 1, 'uploads' => [UploadedFile::fake()->createWithContent('plan.PDF', "%PDF-1.4\n%%EOF")]])
            ->assertSessionHasNoErrors();
        $pdfId = array_key_last($product->fresh()->file_groups['gallery']['files']);
        $pdfUrl = route('eshop.product.file', [$product, 'gallery', $pdfId], false);
        $this->get($catalog)->assertSee(e(json_encode(['url' => $pdfUrl, 'pdf' => true])), false);
        $this->get($pdfUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $save(['visible' => 1, 'uploads' => [UploadedFile::fake()->createWithContent('not.jpg', '%PDF-1.4')->mimeType('application/pdf')]])
            ->assertSessionHasErrors('attachments.gallery.uploads.0');
        $save(['visible' => 0])->assertSessionHasNoErrors();
        $this->get($catalog)->assertDontSee('data-product-image')->assertDontSee($photo);
        $this->get($upload)->assertNotFound();
    }

    public function test_invalid_file_link_does_not_save_other_product_changes(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->contentManager()->create())
            ->put(route('internal.products.update', $product), [
                'name' => 'Neuložený názov',
                'attachments' => ['docs' => ['visible' => 1, 'links' => 'javascript:alert(1)']],
            ] + $product->toArray())->assertSessionHasErrors();
        $this->assertSame($product->name, $product->fresh()->name);
    }

    public function test_saved_surcharge_type_remains_available_for_other_products(): void
    {
        $this->actingAs(User::factory()->contentManager()->create());
        $product = Product::factory()->create();
        $url = route('internal.products.update', $product);
        $data = ['surcharge_name' => 'Špeciálne balenie', 'surcharge_net' => '5.00'] + $product->toArray();
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->put($url, ['surcharge_net' => '7.50'] + $data)->assertSessionHasNoErrors();
        $this->put($url, ['surcharge_name' => '', 'surcharge_net' => ''] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('surcharge_price_suggestions', ['name' => 'Špeciálne balenie', 'currency' => $product->currency, 'net' => 7.50]);
        foreach ([route('internal.products.create'), route('internal.products.edit', $product)] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<option value="Špeciálne balenie"></option>'));
        }
    }

    public function test_fixed_surcharge_is_editable_and_never_included_in_cart_total(): void
    {
        $product = Product::factory()->create(['price' => 10, 'currency' => 'EUR', 'minimum_order_quantity' => 1]);
        $data = $product->toArray();
        $this->actingAs(User::factory()->contentManager()->create());
        $edit = route('internal.products.update', $product);
        $data['surcharge_name'] = 'Dovozný príplatok';
        $this->put($edit, $data)->assertSessionHasErrors([
            'surcharge_net' => 'Zadajte sumu príplatku bez DPH alebo vymažte druh príplatku.',
        ]);
        $data['surcharge_net'] = '50.00';
        $this->put($edit, ['surcharge_name' => ''] + $data)->assertSessionHasErrors([
            'surcharge_name' => 'Zadajte druh príplatku alebo vymažte jeho sumu.',
        ]);
        $this->put($edit, $data)->assertSessionHasNoErrors();
        $this->get(route('internal.products.edit', $product))->assertOk()->assertSee('value="50.00"', false);
        $this->get(route('eshop.catalog.index'))->assertOk()->assertSeeInOrder([
            'title="Dovozný príplatok: 50,00 EUR bez DPH / 61,50 EUR s DPH"', '<span class="shop-surcharge-price">50,00 EUR bez DPH / 61,50 EUR s DPH</span>',
            'class="shop-cart-primary"', '10,00 EUR', '12,30 EUR',
        ], false);
        $this->post(route('eshop.cart.add', $product), ['quantity' => 2])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('20,00 €')->assertDontSee('70,00 €');
        $this->put($edit, array_merge($data, ['surcharge_name' => '', 'surcharge_net' => '']))->assertSessionHasNoErrors();
        $this->get(route('eshop.catalog.index'))->assertDontSee('Dovozný príplatok');
    }

    public function test_missing_required_parameters_explain_why_product_was_not_saved(): void
    {
        $category = CatalogCategory::create(['slug' => 'hinges', 'name' => 'Hinges']);
        $brand = $category->parameters()->create(['name' => 'Farba', 'type' => 'select', 'options' => ['Biela'], 'required' => true]);
        $angle = $category->parameters()->create(['name' => 'Dĺžka', 'type' => 'number', 'required' => true]);
        $product = Product::factory()->create(['category' => 'hinges', 'category_label' => 'Hinges']);
        $data = [...$product->toArray(), 'name' => 'Nový názov', 'parameters' => []];
        $this->actingAs(User::factory()->contentManager()->create());

        $this->from(route('internal.products.edit', $product))
            ->put(route('internal.products.update', $product), $data)
            ->assertRedirect(route('internal.products.edit', $product))
            ->assertSessionHasErrors(['parameters.'.$brand->id, 'parameters.'.$angle->id]);
        $this->assertNotSame('Nový názov', $product->fresh()->name);
        $this->get(route('internal.products.edit', $product))->assertOk()
            ->assertSee('Produkt sa neuložil.')
            ->assertSee('Parameter Farba je povinný.')
            ->assertSee('Parameter Dĺžka je povinný.');
    }

    public function test_product_editor_explains_fields_and_category_parameters(): void
    {
        $category = CatalogCategory::create(['slug' => 'hinges', 'name' => 'Hinges']);
        $category->parameters()->create(['name' => 'Farba', 'type' => 'select', 'options' => ['Biela'], 'required' => true]);
        $this->actingAs(User::factory()->contentManager()->create())
            ->get(route('internal.products.create', ['category' => 'hinges']))->assertOk()
            ->assertSee('Nápoveda: Názov produktu')
            ->assertSee('Nápoveda: Kód kategórie')
            ->assertSee('Nápoveda: Farba')
            ->assertSee('Tento údaj je povinný.')
            ->assertSee('/js/internal-field-help.js', false);
    }

    public function test_content_manager_can_create_update_and_delete_a_product(): void
    {
        $worker = User::factory()->contentManager()->create();
        $data = [
            'name' => 'Servis kovania',
            'slug' => 'servis-kovania',
            'sku' => 'SERV-001',
            'minimum_order_quantity' => 3,
            'sales_unit' => 'm',
            'order_increment' => 3,
            'category' => 'servis',
            'category_label' => 'Servis',
            'price' => '49.90',
            'currency' => 'eur',
            'availability' => 'Na objednávku',
            'short_description' => 'Odborná kontrola a nastavenie nábytkového kovania.',
            'description' => 'Servis zahŕňa kontrolu, nastavenie a odporúčanie ďalšieho postupu.',
            'image_path' => null,
            'is_featured' => '1',
        ];

        $this->actingAs($worker)->post(route('internal.products.store'), $data)->assertRedirect();

        $product = Product::where('slug', 'servis-kovania')->firstOrFail();
        $this->assertSame('EUR', $product->currency);
        $this->assertSame('SERV-001', $product->sku);
        $this->assertSame(3, $product->minimum_order_quantity);
        $this->assertSame('m', $product->sales_unit);
        $this->assertSame(3, $product->order_increment);
        $this->assertTrue($product->is_featured);
        $this->get(route('eshop.catalog.index'))->assertSee('Servis kovania');

        $data['name'] = 'Kompletný servis kovania';
        $this->actingAs($worker)
            ->put(route('internal.products.update', $product), $data)
            ->assertSessionHasNoErrors();
        $this->assertSame('Kompletný servis kovania', $product->fresh()->name);

        $data['minimum_order_quantity'] = 4;
        $this->put(route('internal.products.update', $product), $data)
            ->assertSessionHasErrors('minimum_order_quantity');
        $this->assertSame(3, $product->fresh()->minimum_order_quantity);

        $this->actingAs($worker)
            ->delete(route('internal.products.destroy', $product))
            ->assertRedirect(route('internal.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_customer_cannot_modify_products(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('internal.products.store'), [])
            ->assertForbidden();
    }

    public function test_product_codes_are_limited_to_ten_characters(): void
    {
        $worker = User::factory()->contentManager()->create();
        $data = Product::factory()->make()->toArray();
        $data['sku'] = str_repeat('A', 11);

        $this->actingAs($worker)->get(route('internal.products.create'))
            ->assertOk()
            ->assertSee('name="sku" maxlength="10"', false);
        $this->post(route('internal.products.store'), $data)->assertSessionHasErrors('sku');
        $this->assertDatabaseMissing('products', ['slug' => $data['slug']]);

        $data['sku'] = str_repeat('A', 10);
        $this->post(route('internal.products.store'), $data)->assertSessionHasNoErrors();
        $product = Product::where('slug', $data['slug'])->firstOrFail();
        $this->assertSame($data['sku'], $product->sku);

        $data['sku'] = str_repeat('B', 11);
        $this->put(route('internal.products.update', $product), $data)->assertSessionHasErrors('sku');
        $this->assertSame(str_repeat('A', 10), $product->fresh()->sku);
    }

    public function test_existing_long_product_codes_are_preserved_until_corrected(): void
    {
        $worker = User::factory()->contentManager()->create();
        $product = Product::factory()->create(['sku' => 'ABCDEFGHIJK']);
        $data = $product->toArray();

        $this->actingAs($worker)->get(route('internal.products.edit', $product))
            ->assertOk()
            ->assertSee('value="ABCDEFGHIJK"', false);
        $this->put(route('internal.products.update', $product), $data)->assertSessionHasErrors('sku');
        $this->assertSame('ABCDEFGHIJK', $product->fresh()->sku);

        $data['sku'] = 'ABCDEFGHIJ';
        $this->put(route('internal.products.update', $product), $data)->assertSessionHasNoErrors();
        $this->assertSame('ABCDEFGHIJ', $product->fresh()->sku);
    }
}
