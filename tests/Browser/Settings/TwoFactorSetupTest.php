<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\TwoFactorSecretKeyController;
use PragmaRX\Google2FA\Google2FA;

test('leaving security settings discards unfinished two-factor setup', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->assertVisible('input[readonly]')
        ->click('[data-slot="dialog-close"]')
        ->assertSee('Continue Setup')
        ->click('@settings-nav-profile')
        ->assertPathIs('/settings/profile')
        ->click('@settings-nav-security')
        ->assertSee('Enable 2FA')
        ->assertDontSee('Continue Setup')
        ->assertNoJavaScriptErrors();
});

test('reopening two-factor setup retries a setup key that failed to load', function (): void {
    $failed = false;
    Route::middleware('web')->get('/user/two-factor-secret-key', function (Request $request) use (&$failed) {
        if (! $failed) {
            $failed = true;
            abort(500);
        }

        return app(TwoFactorSecretKeyController::class)->show($request);
    });

    $this->actingAs(User::factory()->create());

    visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->assertSee('Failed to fetch a setup key')
        ->click('[data-slot="dialog-close"]')
        ->click('Enable 2FA')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->assertVisible('input[readonly]')
        ->assertNoJavaScriptErrors();
});

test('confirming two-factor setup discards setup data that loads late', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button');

    $page->script(holdResponses('GET /user/two-factor-qr-code', 'GET /user/two-factor-secret-key'));
    $page->click('Enable 2FA')->script('() => window.heldResponses');

    $page->click('Continue')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret)))
        ->click('Confirm')
        ->assertSee('View Recovery Codes')
        ->script('() => window.releaseResponses()');

    $page->click('Disable 2FA')
        ->click('Enable 2FA')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->assertVisible('input[readonly]')
        ->assertNoJavaScriptErrors();

    $user->refresh();
    $qrCodeSvg = $page->script('() => {
        const src = document.querySelector("img[alt^=Two-factor]").getAttribute("src");
        return decodeURIComponent(src.slice(src.indexOf(",") + 1));
    }');

    expect($qrCodeSvg)->toBe($user->twoFactorQrCodeSvg())
        ->and($page->value('input[readonly]'))->toBe(decrypt($user->two_factor_secret));
});

test('closing two-factor setup during a pending confirmation keeps the setup resumable', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button');

    $page->script(holdResponses('GET /user/two-factor-secret-key', 'POST /user/confirmed-two-factor-authentication'));
    $page->click('Enable 2FA')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->click('Continue')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret)))
        ->click('Confirm')
        ->script('() => window.heldResponses');

    $page->click('[data-slot="dialog-close"]')
        ->assertDontSee('Enable 2FA')
        ->click('Continue Setup')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->script('() => window.releaseResponses()');

    $page->assertSee('View Recovery Codes')
        ->assertNoJavaScriptErrors();
});

test('setup stays resumable after an invalid code while the setup key is loading', function (): void {
    $this->actingAs(User::factory()->create());

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button');

    $page->script(holdResponses('GET /user/two-factor-secret-key'));
    $page->click('Enable 2FA')
        ->assertVisible('img[alt="Two-factor authentication QR code"]')
        ->script('() => window.heldResponses');

    $page->script(holdResponses('POST /user/confirmed-two-factor-authentication'));
    $page->click('Continue')
        ->type('#otp', 'ABCDEF')
        ->click('Confirm')
        ->script('() => window.heldResponses');

    $page->click('[data-slot="dialog-close"]')
        ->script('() => new Promise((resolve) => {
            document.addEventListener("inertia:finish", () => resolve(), { once: true });
            window.releaseResponses();
        })');

    $page->assertDontSee('Enable 2FA')
        ->click('Continue Setup')
        ->click('Continue')
        ->assertSee('The provided two factor authentication code was invalid.')
        ->assertNoJavaScriptErrors();

    expect($page->value('#otp'))->toBe('');
});
