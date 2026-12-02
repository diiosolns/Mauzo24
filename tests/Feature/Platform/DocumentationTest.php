<?php

/*
 * Platform → System and API documentation (docs/ rendered for platform staff).
 */

use App\Http\Controllers\Platform\DocumentationController;

test('the platform footer links to the system and API documentation', function () {
    $this->actingAs(platformUser('support'))->get(route('platform.dashboard'))->assertOk()
        ->assertSee(route('platform.docs.index'), false)->assertSee(route('platform.docs.api'), false)
        ->assertSee('System documentation')->assertSee('API documentation');
});

test('every listed document renders, with working links between documents', function () {
    $admin = platformUser('super_admin');
    $this->actingAs($admin)->get(route('platform.docs.index'))->assertOk()
        ->assertSee('User manual')->assertSee('Deployment (cPanel)')->assertSee(route('platform.docs.show', 'backup-and-recovery'), false);

    foreach (DocumentationController::DOCS as $slug => [$file, $title]) {
        if (! is_file(base_path('docs/'.$file))) {
            continue;
        }
        $html = $this->actingAs($admin)->get(route('platform.docs.show', $slug))->assertOk()->assertSee(e($title), false)->getContent();
        expect($html)->toContain('class="m24-doc"');
    }

    // README-style relative links become documentation pages.
    $deploy = $this->actingAs($admin)->get(route('platform.docs.show', 'deployment'))->getContent();
    expect($deploy)->toContain(route('platform.docs.show', 'backup-and-recovery'))
        ->toContain('<div class="m24-doc-table"><table')   // tables rendered
        ->toContain('id="');                                 // heading anchors for the contents list
});

test('the API documentation shows the guide, the endpoints and downloadable specs', function () {
    $admin = platformUser('admin');
    $this->actingAs($admin)->get(route('platform.docs.api'))->assertOk()
        ->assertSee('API guide')->assertSee(route('platform.docs.show', 'api-endpoints'), false)
        ->assertSee(route('platform.docs.download', 'openapi'), false)->assertSee(route('platform.docs.download', 'postman'), false);
    $this->actingAs($admin)->get(route('platform.docs.show', 'api-endpoints'))->assertOk()->assertSee('/api/v1');

    $res = $this->actingAs($admin)->get(route('platform.docs.download', 'openapi'))->assertOk();
    expect($res->headers->get('content-disposition'))->toContain('mauzo24-openapi.json');
    expect(json_decode(file_get_contents($res->baseResponse->getFile()->getPathname()), true)['openapi'] ?? null)->toStartWith('3.');
    $this->actingAs($admin)->get(route('platform.docs.download', 'postman'))->assertOk();
});

test('only platform staff can read the documentation, and only listed files can be opened', function () {
    [$owner] = ownerWithBusiness();
    $this->actingAs($owner)->get(route('platform.docs.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('platform.docs.api'))->assertForbidden();

    $admin = platformUser('finance');
    $this->actingAs($admin)->get(route('platform.docs.show', 'not-a-doc'))->assertNotFound();
    $this->actingAs($admin)->get('/platform/docs/..%2F.env')->assertNotFound();
    $this->actingAs($admin)->get('/platform/docs/download/env')->assertNotFound();

    auth()->logout();
    $this->get(route('platform.docs.index'))->assertRedirect(route('login'));
});

test('raw HTML inside the documents is escaped, never executed', function () {
    $ref = new ReflectionMethod(DocumentationController::class, 'render');
    [$html] = $ref->invoke(new DocumentationController, "# T\n\n<script>alert(1)</script>\n\n[x](javascript:alert(1))", 'TEST.md');
    expect($html)->not->toContain('<script>alert(1)</script>')->not->toContain('href="javascript:');
});
