<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin\Api;

use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's own field type whose values hold a binding inside them: the test application's fact, a label and a value
 * or a binding in its place, whose handler implements InnerBindingFieldHandlerInterface and injects
 * BindingResolverInterface and BindingValidatorInterface. The test application's Key fact block type holds it. See
 * "Adding a field type" in docs/spec/extending.md and "Bindings" in docs/spec/slots.md
 */
final class InnerBindingsTest extends BuilderApiTestCase
{
    private const FACT = '0193a5be-0000-7000-8000-0000000000f1';

    private const OTHER_FACT = '0193a5be-0000-7000-8000-0000000000f2';

    /**
     * @test
     */
    public function it_gives_the_field_its_binding_types_and_says_its_values_hold_their_bindings_inside_them(): void
    {
        $client = self::signedIn();

        $registry = self::json($client, 'GET', '/admin/cms/api/registry');

        self::assertIsArray($registry);
        self::assertIsArray($registry['blockTypes'] ?? null);
        $keyFact = array_column($registry['blockTypes'], null, 'code')['app_key_fact'] ?? null;
        self::assertIsArray($keyFact);
        self::assertIsArray($keyFact['fields'] ?? null);
        $schema = array_column($keyFact['fields'], 'schema', 'name')['fact'] ?? null;
        self::assertIsArray($schema);
        self::assertSame('app-fact', $schema['x-cms-control'] ?? null);
        self::assertSame(['text', 'number'], $schema['x-cms-bindable'] ?? null);
        self::assertTrue($schema['x-cms-binds-inside'] ?? null);
    }

    /**
     * @test
     */
    public function it_publishes_a_fact_bound_to_a_property_it_accepts_and_shows_the_property_on_the_storefront_or_else_the_fallback(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('About us', 'about-us', [
            self::keyFact(self::FACT, 'Page', ['$bind' => 'entry.title', '$params' => [], '$fallback' => null]),
            self::keyFact(self::OTHER_FACT, 'Welcome', ['$bind' => 'customer.first_name', '$params' => [], '$fallback' => 'friend']),
        ]);
        $csrfToken = self::openBuilder($client, $page);

        self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $page->getUuid()), null, $csrfToken);
        self::assertResponseIsSuccessful();

        $crawler = $client->request('GET', '/en_US/about-us');

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Page: About us', 'Welcome: friend'],
            $crawler->filter('.cms-tree > .app-key-fact')->each(static fn (Crawler $fact): string => sprintf('%s: %s', $fact->filter('dt')->text(), $fact->filter('dd')->text())),
        );
    }

    /**
     * @test
     */
    public function it_refuses_to_publish_a_fact_bound_to_a_property_of_a_type_it_does_not_accept_or_one_the_code_does_not_have(): void
    {
        $client = self::createClient();
        $snippet = self::createSnippet('Product facts', [
            self::keyFact(self::FACT, 'Link', ['$bind' => 'product.url', '$params' => [], '$fallback' => null]),
            self::keyFact(self::OTHER_FACT, 'Colour', ['$bind' => 'product.colour', '$params' => [], '$fallback' => 'Blue']),
        ], context: ['product']);
        $csrfToken = self::openBuilder($client, $snippet);

        $response = self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $snippet->getUuid()), null, $csrfToken);

        self::assertResponseStatusCodeSame(422);
        self::assertIsArray($response);
        self::assertSame([
            ['block' => self::FACT, 'field' => 'fact', 'locale' => 'en_US', 'message' => 'Product URL can\'t be shown in this field.'],
            ['block' => self::OTHER_FACT, 'field' => 'fact', 'locale' => 'en_US', 'message' => 'The bindable property "product.colour" no longer exists, so its fallback shows.'],
        ], $response['errors'] ?? null);
    }

    /**
     * The plugin reads the bindings a value holds from the handler's bindings(), for the context check
     *
     * @test
     */
    public function it_refuses_to_publish_a_fact_bound_to_a_context_key_the_page_does_not_provide(): void
    {
        $client = self::signedIn();
        $page = self::createPageWithBlocks('About us', 'about-us', [self::keyFact(self::FACT, 'Product', ['$bind' => 'product.name', '$params' => [], '$fallback' => null])]);

        self::assertSame(['errors' => [
            ['block' => self::FACT, 'field' => null, 'locale' => null, 'message' => 'The binding "Product name" in the block "Key fact" needs the host-page context "Product page".'],
        ]], self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/validate', $page->getUuid())));
    }

    /**
     * @param array<string, mixed> $binding
     */
    private static function keyFact(string $key, string $label, array $binding): StoredBlock
    {
        return new StoredBlock($key, 'app_key_fact', 1, fields: ['fact' => ['en_US' => ['label' => $label, 'value' => $binding]]]);
    }
}
