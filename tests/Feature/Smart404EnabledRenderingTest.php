<?php

declare(strict_types=1);

use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\Frontend\Data\FrontendRenderContextData;
use Capell\Frontend\Enums\RenderHookLocation;
use Capell\Frontend\Events\FrontendRenderPreparing;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\Render\RenderHookRegistry;
use Capell\Frontend\Support\State\FrontendState;
use Capell\Smart404\Data\Smart404SuggestionData;
use Capell\Smart404\Settings\Smart404Settings;
use Capell\Smart404\Support\RenderHooks\RegisterSmart404Hook;
use Capell\Tests\Support\RenderedHtml;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

it('renders suggestions in the initial error response without a stored setting', function (): void {
    Smart404Settings::fake(['max_suggestions' => 5]);

    Route::get('/smart404-setting-error', static function (): Response {
        $state = (new FrontendState)->markAsError();
        $state->setFrontendData('smart-404.suggestions', collect([
            new Smart404SuggestionData(title: 'Documentation', url: '/docs'),
        ]));
        Frontend::swap($state);

        $registry = new RenderHookRegistry;
        $registry->registerExtension(
            location: RenderHookLocation::AfterContent,
            extension: new RegisterSmart404Hook,
        );
        $output = $registry->renderAll(
            RenderHookLocation::AfterContent,
            scenario: 'frontend-main-layout',
            target: 'capell::layout.main',
        );

        return response()->make('<main><a href="/">Back to home</a>' . $output . '</main>', Response::HTTP_NOT_FOUND);
    });

    $response = $this->get('/smart404-setting-error');
    $response->assertNotFound()->assertElementExists('main a[href="/"]');
    $html = $response->getContent();
    assert(is_string($html));
    $dom = new RenderedHtml($html);

    expect($dom->count('//*[@id="capell-smart-404"]'))->toBe(1)
        ->and($dom->count('//script[@src="' . route('capell-smart-404.script', [], false) . '"]'))->toBe(1)
        ->and($dom->count('//link[@href="' . route('capell-smart-404.styles', [], false) . '"]'))->toBe(1)
        ->and($dom->count('//a[@href="/docs"]'))->toBe(1);
});

it('serves the suggestions endpoint whatever an old enabled config value says', function (): void {
    // Catches: the endpoint being gated on the removed smart_404.enabled setting or its config fallback again.
    config()->set('capell-smart-404.enabled', false);
    app()->offsetUnset(Smart404Settings::class);

    $this->get('/smart-404/suggestions?path=%2Fmissing')
        ->assertOk()
        ->assertJsonStructure(['suggestions']);
});

it('prepares suggestions for every error render', function (): void {
    Smart404Settings::fake(['max_suggestions' => 5]);
    $context = new FrontendState;

    Event::dispatch(new FrontendRenderPreparing(
        context: $context,
        renderContext: new FrontendRenderContextData(
            page: null,
            site: (new Site)->forceFill(['id' => 1]),
            language: (new Language)->forceFill(['id' => 1]),
            layout: null,
            theme: null,
            isError: true,
        ),
    ));

    expect($context->getFrontendData('smart-404.suggestions'))->toBeInstanceOf(Collection::class);
});

it('no longer offers an enabled setting', function (): void {
    expect(property_exists(Smart404Settings::class, 'enabled'))->toBeFalse();
});
