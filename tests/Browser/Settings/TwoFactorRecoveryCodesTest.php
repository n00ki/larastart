<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController;
use PragmaRX\Google2FA\Google2FA;

test('re-enabling two-factor authentication shows the new recovery codes', function (): void {
    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    $oldCode = $user->recoveryCodes()[0];

    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('View Recovery Codes')
        ->assertSee($oldCode)
        ->click('Disable 2FA')
        ->click('Enable 2FA')
        ->assertVisible('input[readonly]');

    $setupKey = $page->value('input[readonly]');

    $page->click('Continue')
        ->type('#otp', app(Google2FA::class)->getCurrentOtp($setupKey))
        ->click('Confirm')
        ->click('View Recovery Codes')
        ->assertSee($user->refresh()->recoveryCodes()[0])
        ->assertDontSee($oldCode)
        ->assertNoJavaScriptErrors();
});

test('reopening recovery codes retries regenerated codes that failed to load', function (): void {
    $fetches = 0;
    Route::middleware('web')->get('/user/two-factor-recovery-codes', function (Request $request) use (&$fetches) {
        if (++$fetches === 2) {
            abort(500);
        }

        return app(RecoveryCodeController::class)->index($request);
    });

    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    $oldCode = $user->recoveryCodes()[0];

    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('View Recovery Codes')
        ->assertSee($oldCode)
        ->click('Regenerate Codes')
        ->assertSee('Failed to fetch recovery codes')
        ->assertDontSee($oldCode);

    $newCodes = $user->refresh()->recoveryCodes();

    $page->click('Hide Recovery Codes')
        ->click('View Recovery Codes')
        ->assertSee($newCodes[0])
        ->assertDontSee('Failed to fetch recovery codes')
        ->assertNoJavaScriptErrors();

    expect($user->refresh()->recoveryCodes())->toBe($newCodes);
});

test('hiding recovery codes during regeneration still shows the new codes', function (): void {
    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    $oldCode = $user->recoveryCodes()[0];

    $this->actingAs($user);

    $page = visit('/settings/security')
        ->fill('password', 'password')
        ->click('@confirm-password-button')
        ->click('View Recovery Codes')
        ->assertSee($oldCode);

    $page->script(holdResponses('POST /user/two-factor-recovery-codes'));
    $page->click('Regenerate Codes')->script('() => window.heldResponses');

    $page->click('Hide Recovery Codes')
        ->click('View Recovery Codes')
        ->assertButtonDisabled('Regenerate Codes')
        ->script('() => window.releaseResponses()');

    $page->assertSee($user->refresh()->recoveryCodes()[0])
        ->assertDontSee($oldCode)
        ->assertNoJavaScriptErrors();
});
