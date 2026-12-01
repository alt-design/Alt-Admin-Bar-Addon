<?php

declare(strict_types=1);

namespace AltDesign\AltAdminBar\Tags;

use AltDesign\AltAdminBar\DTO\MenuItemDTO;
use AltDesign\AltAdminBar\Helpers\Data;
use Exception;
use Illuminate\Foundation\Vite;
use Statamic\Auth\UserTags;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Site;
use Statamic\Tags\Tags;

/**
 * Class AltAdminBar
 *
 * @author   Ben Harvey <ben@alt-design.net>, Benammi Swift <benammi@alt-design.net>, Lucy Ahmed <lucy@alt-design.net>
 * @license  Copyright (C) Alt Design Limited - All Rights Reserved - licensed under the MIT license
 *
 * @link     https://alt-design.net
 */
class AltAdminBar extends Tags
{
    public function __construct(
        protected UserTags $userTags,
        private Vite $vite,
        private Data $data
    ) {
        //
    }

    public function makeKey(): string
    {
        if (! $site = Site::findByUrl(request()->url())) {
            throw new \Exception('Unable to find site exception');
        }

        return sprintf(
            '%s/%s/%s/%s',
            'collections',
            $this->context['collection']->handle,
            $site->handle(),
            $this->context['page']->id
        );
    }

    /**
     * Usage: {{ alt_admin_bar }}
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Foundation\Application|\Illuminate\View\View|void
     *
     * @throws Exception
     */
    public function index()
    {
        //  Don't even bother if they're not logged in super-users.
        if (! auth()->user() || ! auth()->user()->isSuper()) {
            return;
        }

        $ourItems = $this->buildMenuOptions();

        $menuItems = collect(event('alt_admin_menu_items', [$ourItems]))->last();

        if (! is_array($menuItems)) {
            $menuItems = $ourItems;
        }

        $entry = $this->currentEntry();

        return view('alt-admin-bar::bar', [
            'adminBarStyles' => $this->styles(),
            'menuItems' => $menuItems,
            'avatar' => auth()?->user()?->name[0] ?? '', // We have at least the user
            'preferencesUrl' => cp_route('preferences.user.edit'),
            'profileUrl' => cp_route('account'),
            'isEntry' => $entry !== null,
            'revisionsEnabled' => $entry && config('statamic.revisions.enabled'),
            ...$this->revisionViewData($entry),
        ]);
    }

    private function currentEntry(): ?Entry
    {
        $page = $this->context->get('page');

        return $page instanceof Entry ? $page : null;
    }

    /**
     * @return array{revisions: mixed, revisionHrefData: array<string, string>, activeEpoch: ?int}
     *
     * @throws Exception
     */
    private function revisionViewData(?Entry $entry): array
    {
        if (! $entry) {
            return [
                'revisions' => collect(),
                'revisionHrefData' => [],
                'activeEpoch' => null,
            ];
        }

        return [
            'revisions' => Data::getRevisionRepository(
                $entry->collectionHandle(),
                $entry->id()
            ),
            'revisionHrefData' => [
                'collection' => $entry->collectionHandle(),
                'site' => Data::getSite()->handle(),
                'page' => $entry->id(),
            ],
            'activeEpoch' => $this->data->getRevisionEpoch(
                $entry->collectionHandle(),
                $entry->id()
            ),
        ];
    }

    private function styles(): string
    {
        return sprintf(
            '<link rel="stylesheet" href="%s"/>',
            $this->vite
                ->useHotfile(
                    __DIR__.'/../../resources/dist/hot'
                )->useBuildDirectory(
                    'vendor/alt-admin-bar/build'
                )->asset(
                    'resources/css/alt-admin-bar.css'
                )
        );
    }

    /**
     * @return array $items
     *
     * @throws Exception
     */
    private function buildMenuOptions(): array
    {
        $items = [];
        $menuConfig = $this->data->getMenuConfig();
        foreach ($menuConfig as $menuItem) {
            $children = [];
            foreach ($menuItem['children'] ?? [] as $item) {
                $children[] = MenuItemDTO::make($item);
            }

            $dtoData = $menuItem;
            $dtoData['children'] = $children;

            $items[] = MenuItemDTO::make($dtoData);
        }

        return $items;
    }
}
