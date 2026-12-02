<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin\Api;

final class RegistryTest extends BuilderApiTestCase
{
    /**
     * @test
     */
    public function it_needs_an_admin_user(): void
    {
        $client = self::createClient();

        $client->request('GET', '/admin/cms/api/registry');

        self::assertResponseRedirects('http://localhost/admin/login');
    }

    /**
     * @test
     */
    public function it_answers_the_block_types_with_their_field_schemas_and_the_ui_strings(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertIsArray($registry);
        self::assertIsArray($registry['blockTypes']);

        $heading = self::blockTypes($registry)['heading'];
        self::assertSame('heading', $heading['code']);
        self::assertSame('Heading', $heading['label']);
        self::assertSame(1, $heading['version']);
        self::assertSame([
            [
                'name' => 'text',
                'schema' => [
                    'type' => 'string',
                    'x-cms-options' => ['maxLength' => null],
                    'x-cms-type' => 'text',
                    'x-cms-label' => 'Text',
                    'x-cms-help' => null,
                    'x-cms-required' => true,
                    'x-cms-translatable' => true,
                    'x-cms-bindable' => ['text', 'number'],
                ],
            ],
            [
                'name' => 'level',
                'schema' => [
                    'type' => 'string',
                    'enum' => ['h1', 'h2', 'h3', 'h4'],
                    'x-cms-options' => [
                        'choices' => ['h1' => 'Heading 1', 'h2' => 'Heading 2', 'h3' => 'Heading 3', 'h4' => 'Heading 4'],
                        'multiple' => false,
                    ],
                    'default' => 'h2',
                    'x-cms-type' => 'choice',
                    'x-cms-label' => 'Level',
                    'x-cms-help' => null,
                    'x-cms-required' => false,
                    'x-cms-translatable' => false,
                ],
            ],
        ], $heading['fields']);

        self::assertSame([
            [
                'name' => 'title',
                'schema' => [
                    'type' => 'string',
                    'x-cms-options' => ['maxLength' => null],
                    'x-cms-type' => 'text',
                    'x-cms-label' => 'Title',
                    'x-cms-help' => null,
                    'x-cms-required' => true,
                    'x-cms-translatable' => true,
                    'x-cms-bindable' => ['text', 'number'],
                ],
            ],
            [
                'name' => 'content',
                'schema' => [
                    'type' => 'object',
                    'properties' => ['type' => ['const' => 'doc'], 'content' => ['type' => 'array']],
                    'required' => ['type', 'content'],
                    'x-cms-type' => 'rich_text',
                    'x-cms-label' => 'Content',
                    'x-cms-help' => null,
                    'x-cms-required' => false,
                    'x-cms-translatable' => true,
                    'x-cms-bindable' => ['text', 'number'],
                    'x-cms-binds-inside' => true,
                ],
            ],
        ], self::blockTypes($registry)['accordion_item']['fields']);

        self::assertIsArray($registry['strings']);
        self::assertSame('Saving…', $registry['strings']['setono_sylius_cms.builder.saving'] ?? null);
        self::assertSame('Saved', $registry['strings']['setono_sylius_cms.builder.saved'] ?? null);
        self::assertSame('Publish', $registry['strings']['setono_sylius_cms.builder.publish'] ?? null);
    }

    /**
     * @test
     */
    public function it_answers_what_each_block_type_may_hold_and_where_it_may_sit(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);
        $blockTypes = self::blockTypes($registry);

        // The test application's own Store hours, Key fact and Product note come first: an app's services are defined
        // before a bundle's. Embed code comes last, opted in to in the test application's config
        self::assertSame(['app_store_hours', 'app_key_fact', 'app_product_note', 'group', 'columns', 'column', 'spacer', 'heading', 'rich_text', 'image', 'video', 'button', 'banner', 'accordion', 'accordion_item', 'link_list', 'link', 'downloads', 'products', 'taxons', 'entries', 'carousel', 'first_match', 'snippet', 'embed_code'], array_keys($blockTypes));

        self::assertSame([['type' => 'column', 'min' => 2, 'max' => 4]], $blockTypes['columns']['children']);
        self::assertNull($blockTypes['columns']['parents']);
        self::assertSame(['columns'], $blockTypes['column']['parents']);

        $all = [
            ['type' => 'app_store_hours', 'min' => null, 'max' => null],
            ['type' => 'app_key_fact', 'min' => null, 'max' => null],
            ['type' => 'app_product_note', 'min' => null, 'max' => null],
            ['type' => 'group', 'min' => null, 'max' => null],
            ['type' => 'columns', 'min' => null, 'max' => null],
            ['type' => 'spacer', 'min' => null, 'max' => null],
            ['type' => 'heading', 'min' => null, 'max' => null],
            ['type' => 'rich_text', 'min' => null, 'max' => null],
            ['type' => 'image', 'min' => null, 'max' => null],
            ['type' => 'video', 'min' => null, 'max' => null],
            ['type' => 'button', 'min' => null, 'max' => null],
            ['type' => 'banner', 'min' => null, 'max' => null],
            ['type' => 'accordion', 'min' => null, 'max' => null],
            ['type' => 'link_list', 'min' => null, 'max' => null],
            ['type' => 'downloads', 'min' => null, 'max' => null],
            ['type' => 'products', 'min' => null, 'max' => null],
            ['type' => 'taxons', 'min' => null, 'max' => null],
            ['type' => 'entries', 'min' => null, 'max' => null],
            ['type' => 'carousel', 'min' => null, 'max' => null],
            ['type' => 'first_match', 'min' => null, 'max' => null],
            ['type' => 'snippet', 'min' => null, 'max' => null],
            ['type' => 'embed_code', 'min' => null, 'max' => null],
        ];
        self::assertSame($all, $blockTypes['group']['children']);
        self::assertSame($all, $blockTypes['column']['children']);
        self::assertSame($all, $blockTypes['first_match']['children']);
        self::assertSame($all, $blockTypes['carousel']['children']);
        self::assertSame([], $blockTypes['first_match']['fields']);
        self::assertSame([], $blockTypes['spacer']['children']);
        self::assertSame([], $blockTypes['heading']['children']);
        self::assertSame([], $blockTypes['rich_text']['children']);

        self::assertSame([['type' => 'accordion_item', 'min' => 1, 'max' => null]], $blockTypes['accordion']['children']);
        self::assertNull($blockTypes['accordion']['parents']);
        self::assertSame(['accordion'], $blockTypes['accordion_item']['parents']);
        self::assertSame([], $blockTypes['accordion_item']['children']);

        self::assertSame([['type' => 'button', 'min' => null, 'max' => null]], $blockTypes['banner']['children']);
        self::assertNull($blockTypes['banner']['parents']);
        self::assertNull($blockTypes['button']['parents'], 'A Button goes in a Banner and anywhere else');

        self::assertSame([['type' => 'link', 'min' => null, 'max' => null]], $blockTypes['link_list']['children']);
        self::assertSame(['link_list'], $blockTypes['link']['parents']);
        self::assertSame([], $blockTypes['link']['children']);

        self::assertSame('/bundles/setonosyliuscmsplugin/thumbnail/block/columns.svg', $blockTypes['columns']['thumbnail']);
        self::assertFalse($blockTypes['spacer']['disabled']);

        // The Snippet block holds no blocks: it shows its snippet's
        self::assertSame([], $blockTypes['snippet']['children']);
        self::assertSame([[
            'name' => 'snippet',
            'schema' => [
                'type' => 'string',
                'format' => 'uuid',
                'x-cms-type' => 'snippet',
                'x-cms-label' => 'Snippet',
                'x-cms-help' => null,
                'x-cms-required' => true,
                'x-cms-translatable' => false,
            ],
        ]], $blockTypes['snippet']['fields']);

        // The test application adds content types of its own: announcements, without a URL and so without layouts, and
        // store locations, with a URL, a layout of their own and no block tree. It adds a layout of its own to pages. The
        // blog's content types ship with the plugin
        self::assertIsArray($registry['contentTypes']);
        self::assertSame(['announcement', 'store_location', 'page', 'snippet', 'blog_post', 'blog_category', 'faq_item', 'faq_category'], array_column($registry['contentTypes'], 'code'));
        $subtitle = ['name' => 'subtitle', 'schema' => ['type' => 'string', 'x-cms-options' => ['maxLength' => null], 'x-cms-type' => 'text', 'x-cms-label' => 'Subtitle', 'x-cms-help' => null, 'x-cms-required' => true, 'x-cms-translatable' => false]];
        self::assertSame(['code' => 'announcement', 'label' => 'Announcement', 'blocks' => $all, 'prefix' => null, 'categoryType' => null, 'homepage' => false, 'provides' => ['entry'], 'layouts' => [], 'fields' => [$subtitle]], $registry['contentTypes'][0]);
        $storeLocation = $registry['contentTypes'][1];
        self::assertIsArray($storeLocation);
        /** @var list<array{name: string, schema: array{'x-cms-translatable': bool}}> $fields */
        $fields = $storeLocation['fields'];
        self::assertSame([null, 'stores', [['city', false], ['banner', false], ['directions', true]]], [$storeLocation['blocks'], $storeLocation['prefix'], array_map(static fn (array $field): array => [$field['name'], $field['schema']['x-cms-translatable']], $fields)]);
        $page = $registry['contentTypes'][2];
        self::assertIsArray($page);
        self::assertSame(['page', 'Page', $all, '', true], [$page['code'], $page['label'], $page['blocks'], $page['prefix'], $page['homepage']]);
        self::assertIsArray($page['layouts']);
        $layouts = [];
        foreach ($page['layouts'] as $layout) {
            self::assertIsArray($layout);
            self::assertIsArray($layout['fields']);
            $layouts[] = [$layout['code'], $layout['label'], $layout['thumbnail'], $layout['default'], $layout['shows'], array_column($layout['fields'], 'name')];
        }
        self::assertSame([
            ['standard', 'Standard', '/bundles/setonosyliuscmsplugin/thumbnail/layout/page/standard.svg', true, ['title'], ['showTitle']],
            ['landing', 'Landing', null, false, [], ['tagline', 'transparentHeader']],
        ], $layouts);
    }

    /**
     * The builder leaves a block type out of the picker when its needs aren't provided: the test application's Product
     * note needs the product, which a page doesn't provide, and names why. See "Block picker" in docs/spec/builder.md
     *
     * @test
     */
    public function it_answers_what_each_block_type_needs_what_each_content_type_provides_and_why_the_picker_leaves_one_out(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);
        $blockTypes = self::blockTypes($registry);

        self::assertSame(['product'], $blockTypes['app_product_note']['needs']);
        self::assertSame([], $blockTypes['heading']['needs']);

        self::assertIsArray($registry['contentTypes']);
        self::assertSame(['announcement' => ['entry'], 'store_location' => ['entry'], 'page' => ['entry'], 'snippet' => null, 'blog_post' => ['entry'], 'blog_category' => ['entry'], 'faq_item' => ['entry'], 'faq_category' => ['entry']], array_column($registry['contentTypes'], 'provides', 'code'));

        self::assertSame([
            ['key' => 'product', 'label' => 'Product page'],
            ['key' => 'taxon', 'label' => 'Taxon page'],
            ['key' => 'entry', 'label' => 'Entry page'],
        ], $registry['contextKeys']);
        self::assertIsArray($registry['slots']);
        self::assertContains(['identifier' => 'product.after_price', 'label' => 'Product page: under the price', 'provides' => ['product']], $registry['slots']);

        self::assertIsArray($registry['strings']);
        self::assertSame('Needs: %context%', $registry['strings']['setono_sylius_cms.builder.needs_context'] ?? null);
    }

    /**
     * @test
     */
    public function it_answers_the_group_styles_plus_the_one_the_test_app_adds_in_its_config(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);
        $blockTypes = self::blockTypes($registry);

        self::assertSame([
            ['code' => 'muted', 'label' => 'Muted'],
            ['code' => 'dark', 'label' => 'Dark'],
            ['code' => 'brand', 'label' => 'Brand'],
        ], $blockTypes['group']['styles']);
        self::assertSame([], $blockTypes['heading']['styles']);
    }

    /**
     * @test
     */
    public function it_answers_the_link_targets_the_shipped_ones_first_and_the_button_with_its_link_and_styles(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);

        self::assertSame([
            ['code' => 'entry', 'label' => 'Entry', 'translatableRef' => false],
            ['code' => 'product', 'label' => 'Product', 'translatableRef' => false],
            ['code' => 'taxon', 'label' => 'Taxon', 'translatableRef' => false],
            ['code' => 'media', 'label' => 'Document or video', 'translatableRef' => false],
            ['code' => 'url', 'label' => 'URL', 'translatableRef' => true],
            ['code' => 'app_store', 'label' => 'Store', 'translatableRef' => false],
        ], $registry['linkTargets']);

        $button = self::blockTypes($registry)['button'];
        self::assertSame('Button', $button['label']);
        self::assertSame([['code' => 'primary', 'label' => 'Primary'], ['code' => 'secondary', 'label' => 'Secondary']], $button['styles']);
        self::assertIsArray($button['fields']);
        $link = $button['fields'][0] ?? null;
        self::assertIsArray($link);
        self::assertSame('link', $link['name']);
        $schema = $link['schema'];
        self::assertIsArray($schema);
        self::assertSame(['link', 'Link', true, false], [$schema['x-cms-type'], $schema['x-cms-label'], $schema['x-cms-required'], $schema['x-cms-translatable']]);
        self::assertSame(['targets' => ['entry', 'product', 'taxon', 'media', 'url', 'app_store'], 'translatable' => null], $schema['x-cms-options']);
        self::assertSame([['url'], true], [$schema['x-cms-bindable'] ?? null, $schema['x-cms-binds-inside'] ?? null], 'A Link holds its binding in its ref');
    }

    /**
     * @test
     */
    public function it_answers_the_image_block_with_a_required_image_an_alt_text_and_a_caption_per_language_and_a_link(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);

        $image = self::blockTypes($registry)['image'];
        self::assertSame('Image', $image['label']);
        self::assertSame('/bundles/setonosyliuscmsplugin/thumbnail/block/image.svg', $image['thumbnail']);
        self::assertSame([], $image['children']);
        self::assertIsArray($image['fields']);

        $fields = [];
        foreach ($image['fields'] as $field) {
            self::assertIsArray($field);
            self::assertIsArray($field['schema']);
            self::assertIsString($field['name']);
            $fields[$field['name']] = [$field['schema']['x-cms-type'], $field['schema']['x-cms-label'], $field['schema']['x-cms-required'], $field['schema']['x-cms-translatable']];
        }

        self::assertSame([
            'image' => ['media', 'Image', true, false],
            'alt' => ['text', 'Alt text', false, true],
            'caption' => ['text', 'Caption', false, true],
            'link' => ['link', 'Link', false, false],
        ], $fields);
    }

    /**
     * @test
     */
    public function it_answers_the_products_and_taxons_blocks_with_their_list_fields(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);
        $blockTypes = self::blockTypes($registry);

        self::assertSame(['Products', 'Taxons'], [$blockTypes['products']['label'], $blockTypes['taxons']['label']]);
        // Compared regardless of key order
        self::assertEquals(
            [
                [
                    'name' => 'products',
                    'schema' => [
                        // Hand-picked codes, or a source of products
                        'anyOf' => [
                            ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1]],
                            [
                                'type' => 'object',
                                'properties' => [
                                    '$source' => ['type' => 'string', 'minLength' => 1],
                                    '$params' => ['type' => 'object'],
                                    '$limit' => ['type' => 'integer', 'minimum' => 1],
                                ],
                                'required' => ['$source', '$params', '$limit'],
                                'additionalProperties' => false,
                            ],
                        ],
                        'x-cms-options' => ['max' => null, 'sources' => ['products_in_taxon', 'bestsellers', 'newest_products', 'product_associations', 'same_taxon_products'], 'limit' => 8],
                        'x-cms-type' => 'products',
                        'x-cms-label' => 'Products',
                        'x-cms-help' => null,
                        'x-cms-required' => false,
                        'x-cms-translatable' => false,
                    ],
                ],
                [
                    'name' => 'display',
                    'schema' => [
                        'type' => 'string',
                        'enum' => ['grid', 'carousel'],
                        'x-cms-options' => ['choices' => ['grid' => 'Grid', 'carousel' => 'Carousel'], 'multiple' => false],
                        'x-cms-type' => 'choice',
                        'x-cms-label' => 'Display',
                        'x-cms-help' => null,
                        'x-cms-required' => false,
                        'x-cms-translatable' => false,
                        'default' => 'grid',
                    ],
                ],
            ],
            $blockTypes['products']['fields'],
        );

        $taxons = $blockTypes['taxons']['fields'];
        self::assertIsArray($taxons);
        self::assertIsArray($taxons[0]);
        self::assertSame('taxons', $taxons[0]['name']);
        self::assertIsArray($taxons[0]['schema']);
        self::assertSame(['taxons', 'Taxons'], [$taxons[0]['schema']['x-cms-type'], $taxons[0]['schema']['x-cms-label']]);
    }

    /**
     * @test
     */
    public function it_answers_the_carousel_block_with_its_slides_per_view_autoplay_and_interval_in_whole_seconds(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');
        self::assertIsArray($registry);
        $carousel = self::blockTypes($registry)['carousel'];

        self::assertSame('Carousel', $carousel['label']);
        self::assertSame('/bundles/setonosyliuscmsplugin/thumbnail/block/carousel.svg', $carousel['thumbnail']);
        self::assertIsArray($carousel['fields']);
        $fields = array_column($carousel['fields'], 'schema', 'name');
        self::assertSame(['perView', 'autoplay', 'interval'], array_keys($fields));
        self::assertIsArray($fields['perView']);
        self::assertSame(['1', '2', '3', '4'], $fields['perView']['enum']);
        self::assertSame('1', $fields['perView']['default']);
        self::assertIsArray($fields['autoplay']);
        self::assertSame(['toggle', false], [$fields['autoplay']['x-cms-type'], $fields['autoplay']['default']]);
        // Compared regardless of key order
        self::assertEquals(
            [
                'type' => 'integer',
                'minimum' => 2,
                'maximum' => 30,
                'x-cms-options' => ['min' => 2, 'max' => 30, 'step' => null, 'integer' => true],
                'x-cms-type' => 'number',
                'x-cms-label' => 'Interval',
                'x-cms-help' => 'The seconds each slide shows while it autoplays, from 2 to 30.',
                'x-cms-required' => false,
                'x-cms-translatable' => false,
                'default' => 5,
                'x-cms-bindable' => ['number'],
            ],
            $fields['interval'],
        );
    }

    /**
     * @param array<array-key, mixed> $registry
     *
     * @return array<string, array<string, mixed>> the block types by code
     */
    private static function blockTypes(array $registry): array
    {
        self::assertIsArray($registry['blockTypes']);

        /** @var array<string, array<string, mixed>> $blockTypes */
        $blockTypes = array_column($registry['blockTypes'], null, 'code');

        return $blockTypes;
    }
}
