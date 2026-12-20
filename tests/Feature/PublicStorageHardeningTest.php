<?php

it('does not let visitors create files or folders under public storage', function () {
    $this->get('/storage/.cache/probe-dir/x.png?a=.php')->assertClientError();

    expect(public_path('storage/.cache/probe-dir'))->not->toBeDirectory();
});

it('blocks php execution in the public storage folder', function () {
    expect(file_get_contents(storage_path('app/public/.htaccess')))
        ->toContain('Require all denied')
        ->toContain('php');
});
