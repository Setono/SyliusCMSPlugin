<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/**
 * A project's own shop page, which renders an entry with a template of its own, as a theme would: the plugin doesn't
 * render that template, so it has no render context of the plugin's. Only ThemeTemplateKernel registers it
 */
final readonly class FeaturedPostAction
{
    public function __construct(
        private EntryRepositoryInterface $entries,
        private Environment $twig,
    ) {
    }

    public function __invoke(string $uuid): Response
    {
        $post = $this->entries->findOneByUuid($uuid) ?? throw new NotFoundHttpException();

        return new Response($this->twig->render('featured_post.html.twig', ['post' => $post]));
    }
}
