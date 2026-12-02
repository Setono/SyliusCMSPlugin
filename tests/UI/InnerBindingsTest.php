<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\UI;

use Playwright\Assertions\Expect;

/**
 * A project's own field type whose values hold a binding inside them: the test application's fact, whose field control
 * binds the fact's value to a property .builder.bindableProperties() lists, and whose handler resolves it in the
 * preview. See "Field controls" and "Adding a field type" in docs/spec/extending.md
 */
final class InnerBindingsTest extends UITestCase
{
    /**
     * @test
     */
    public function it_lets_an_editor_bind_a_fact_s_value_in_its_field_control_and_see_the_bound_value_in_the_preview(): void
    {
        $this->signInAsAdmin();
        $page = self::createPage('About us', 'about-us');

        $browser = $this->visit(sprintf('/admin/cms/entry/%s/builder', $page->getUuid()));
        $browser->getByRole('button', ['name' => 'Add block', 'exact' => true])->click();
        $browser->getByRole('dialog', ['name' => 'Add block'])->getByRole('button', ['name' => 'Key fact', 'exact' => true])->click();

        $control = $browser->getByRole('group', ['name' => 'Fact']);
        $control->getByRole('textbox', ['name' => 'Label'])->fill('Page');
        $control->getByRole('textbox', ['name' => 'Value'])->fill('Our page');
        $preview = $browser->frameLocator('iframe[title="Preview"]');
        Expect::locator($preview->locator('.cms-tree > .app-key-fact dd'))->toHaveText('Our page');

        // The control lists the text and number properties that fit a page: its own entry's, the channel's and the
        // customer's, and not the product's
        $shows = $control->getByRole('combobox', ['name' => 'Show instead']);
        self::assertTexts(['—', 'Entry title', 'Channel name', 'Channel contact email', 'Channel contact phone', 'Customer first name', 'Customer last name', 'Customer full name'], $shows->locator('option'));
        $shows->selectOption('Entry title');

        // What was typed is the binding's fallback, and the preview shows the page's own title
        Expect::locator($control->getByRole('textbox', ['name' => 'Fallback']))->toHaveValue('Our page');
        Expect::locator($preview->locator('.cms-tree > .app-key-fact dt'))->toHaveText('Page');
        Expect::locator($preview->locator('.cms-tree > .app-key-fact dd'))->toHaveText('About us');
        Expect::locator($browser->getByRole('status'))->toHaveText('Saved');

        // What it saved is what the builder shows when it opens again
        $browser = $this->visit(sprintf('/admin/cms/entry/%s/builder', $page->getUuid()));
        $browser->getByRole('navigation', ['name' => 'Blocks'])->getByRole('button', ['name' => 'Key fact', 'exact' => false])->first()->click();
        $control = $browser->getByRole('group', ['name' => 'Fact']);
        Expect::locator($control->getByRole('combobox', ['name' => 'Show instead']))->toHaveValue('entry.title');
        Expect::locator($control->getByRole('textbox', ['name' => 'Fallback']))->toHaveValue('Our page');
        Expect::locator($browser->frameLocator('iframe[title="Preview"]')->locator('.cms-tree > .app-key-fact dd'))->toHaveText('About us');
    }
}
