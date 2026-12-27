<?php

declare(strict_types=1);

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

test('two-factor confirmation finishes after the user leaves the confirmation step', function (string $leave): void {
    $this->actingAs(User::factory()->create());

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->assertVisible('input[readonly]');

    $setupKey = $page->value('input[readonly]');

    $page->script(holdResponses('POST /user/confirmed-two-factor-authentication'));
    $page->click('Continue')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp($setupKey))
        ->click('Confirm')
        ->script('() => window.heldResponses');

    $page->click($leave)
        ->assertMissing('#otp')
        ->script('() => window.releaseResponses()');

    $page->assertSee('View Recovery Codes')
        ->click('Disable 2FA')
        ->assertSee('Enable 2FA')
        ->assertDontSee('Continue Setup')
        ->assertNoJavaScriptErrors();
})->with([
    'back' => 'Back',
    'close' => '[data-slot="dialog-close"]',
]);

test('a confirmed two-factor code does not prefill the next setup', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->click('Continue')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret)))
        ->click('Confirm')
        ->assertSee('View Recovery Codes')
        ->click('Disable 2FA')
        ->click('Enable 2FA')
        ->click('Continue')
        ->assertVisible('#otp')
        ->assertNoJavaScriptErrors();

    expect($page->value('#otp'))->toBe('');
});

test('re-entering two-factor confirmation waits for the pending code check', function (): void {
    $this->actingAs(User::factory()->create());

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->assertVisible('input[readonly]');

    $setupKey = $page->value('input[readonly]');

    $page->script(holdResponses('POST /user/confirmed-two-factor-authentication'));
    $page->click('Continue')
        ->type('#otp', 'ABCDEF')
        ->click('Confirm')
        ->script('() => window.heldResponses');

    $page->click('Back')
        ->click('Continue')
        ->assertDisabled('#otp')
        ->assertButtonDisabled('Confirm')
        ->script('() => window.releaseResponses()');

    $page->assertSee('The provided two factor authentication code was invalid.')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp($setupKey))
        ->click('Confirm')
        ->assertSee('View Recovery Codes')
        ->assertNoJavaScriptErrors();
});

test('an invalid two-factor code stays visible after closing and reopening setup', function (bool $releaseBeforeClose): void {
    $this->actingAs(User::factory()->create());

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('Enable 2FA')
        ->assertVisible('input[readonly]');

    $page->script(holdResponses('POST /user/confirmed-two-factor-authentication'));
    $page->click('Continue')
        ->type('#otp', 'ABCDEF')
        ->click('Confirm')
        ->script('() => window.heldResponses');

    if ($releaseBeforeClose) {
        $page->script('() => window.releaseResponses()');
        $page->assertSee('The provided two factor authentication code was invalid.')
            ->click('[data-slot="dialog-close"]');
    } else {
        $page->click('[data-slot="dialog-close"]')
            ->script('() => window.releaseResponses()');
    }

    $page->click('Continue Setup')
        ->click('Continue')
        ->assertSee('The provided two factor authentication code was invalid.')
        ->assertNoJavaScriptErrors();

    expect($page->value('#otp'))->toBe('');
})->with([
    'response before close' => true,
    'response after close' => false,
]);
