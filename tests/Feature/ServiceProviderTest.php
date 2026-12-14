<?php

it('registers the admin bar view namespace against existing directories', function () {
    $paths = app('view')->getFinder()->getHints()['alt-admin-bar'];

    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        expect(is_dir($path))->toBeTrue();
    }
});
