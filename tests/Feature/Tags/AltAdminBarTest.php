<?php

use AltDesign\AltAdminBar\Tags\AltAdminBar;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Statamic\Facades\User;

function renderAdminBar(array $context = []): ?string
{
    return app(AltAdminBar::class)
        ->setContext($context)
        ->setParameters([])
        ->index()
        ?->render();
}

function actingAsSuperUser(): void
{
    test()->actingAs(
        User::make()
            ->id('super-user')
            ->email('super@example.com')
            ->set('name', 'Super User')
            ->makeSuper()
    );
}

function makeEntry(): EntryContract
{
    Collection::make('pages')->save();

    return Entry::make()->collection('pages')->id('home')->slug('home');
}

const EDIT_LINK = '/<span>\s*Edit\s*<\/span>/';

it('renders nothing for a guest', function () {
    expect(renderAdminBar())->toBeNull();
});

it('renders nothing for a user who is not a super user', function () {
    test()->actingAs(User::make()->id('editor')->email('editor@example.com'));

    expect(renderAdminBar())->toBeNull();
});

it('renders without the edit link or revisions when the page is not an entry', function (array $context) {
    config()->set('statamic.revisions.enabled', true);
    actingAsSuperUser();

    $html = renderAdminBar($context);

    expect($html)
        ->toContain('id="alt-admin-bar"')
        ->toContain('Hey there Super User!')
        ->not->toMatch(EDIT_LINK)
        ->not->toContain('Revisions');
})->with([
    'no page in the context' => [[]],
    'a page that is not an entry' => [['page' => ['title' => 'Page not found']]],
]);

it('renders the edit link when the page is an entry', function () {
    actingAsSuperUser();

    expect(renderAdminBar(['page' => makeEntry()]))
        ->toContain('id="alt-admin-bar"')
        ->toMatch(EDIT_LINK)
        ->toContain('/cp/collections/pages/entries/home');
});

it('renders the revisions menu on an entry when revisions are enabled', function () {
    config()->set('statamic.revisions.enabled', true);
    actingAsSuperUser();

    expect(renderAdminBar(['page' => makeEntry()]))->toContain('Revisions');
});

it('renders the edit link without revisions when the page is a taxonomy term', function () {
    config()->set('statamic.revisions.enabled', true);
    actingAsSuperUser();
    Taxonomy::make('tags')->save();

    $term = Term::make()->taxonomy('tags')->slug('news')->in(Site::default()->handle());

    expect(renderAdminBar(['page' => $term]))
        ->toMatch(EDIT_LINK)
        ->toContain('/cp/taxonomies/tags/terms/news')
        ->not->toContain('Revisions');
});
