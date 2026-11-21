<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\I18n\DateTime;
use Cake\Routing\Router;
use Crustum\InertiaCakephp\Inertia;
use Crustum\InertiaCakephp\Page\Page;
use TestApp\Model\Entity\User;

/**
 * Inertia response scan target.
 */
class InertiaController
{
    /**
     * Render the home page.
     *
     * @return \Crustum\InertiaCakephp\Page\Page
     */
    public function show(): Page
    {
        return Inertia::render('Home', [
            'showNav' => true,
            'title' => 'Home',
            'keywords' => ['home', 'page'],
            'date' => DateTime::now(),
            'url' => Router::url('/'),
        ]);
    }

    /**
     * Render one of two page shapes.
     *
     * @param bool $first Whether to render the first shape
     * @return \Crustum\InertiaCakephp\Page\Page
     */
    public function multiReturn(bool $first = true): Page
    {
        if ($first) {
            return Inertia::render('Multi', [
                'first' => true,
                'second' => 'second',
                'third' => 3,
            ]);
        }

        return Inertia::render('Multi', [
            'first' => false,
            'second' => null,
        ]);
    }

    /**
     * Render a post page with lazy props.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return \Crustum\InertiaCakephp\Page\Page
     */
    public function withParam(User $user): Page
    {
        $shared = Inertia::getShared('server');

        return Inertia::render('Posts/Show', [
            'isPublished' => fn(): bool => $user->post->isPublished(),
            'isOwner' => true,
            'title' => fn(): string => $user->post->title,
            'post' => ['owner' => $user->name, 'shared' => $shared],
        ]);
    }

    /**
     * Render a page from request identity data.
     *
     * @return \Crustum\InertiaCakephp\Page\Page
     */
    public function withVariable(): Page
    {
        return Inertia::render('Posts/Variable', [
            'isPublished' => true,
            'title' => 'Variable',
        ]);
    }

    /**
     * Render nested return shapes.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return \Crustum\InertiaCakephp\Page\Page
     */
    public function nestedReturns(User $user): Page
    {
        $statuses = collection(['draft', 'published', 'archived'])
            ->map(fn(string $status): string => strtoupper($status))
            ->toList();

        return Inertia::render('Posts/NestedReturns', [
            'statuses' => $statuses,
        ]);
    }
}
