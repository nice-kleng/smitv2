<?php

use App\Models\PortalSetting;

test('hashed pin matches only the correct pin', function () {
    $hash = password_hash('portal-secret-1', PASSWORD_DEFAULT);

    expect(PortalSetting::pinMatches('portal-secret-1', $hash))->toBeTrue()
        ->and(PortalSetting::pinMatches('bukan-pin-nya', $hash))->toBeFalse();
});

test('legacy plaintext pin still matches timing-safe', function () {
    expect(PortalSetting::pinMatches('pin-lama-12345', 'pin-lama-12345'))->toBeTrue()
        ->and(PortalSetting::pinMatches('salah', 'pin-lama-12345'))->toBeFalse();
});

test('empty stored pin never matches', function () {
    expect(PortalSetting::pinMatches('apapun', null))->toBeFalse()
        ->and(PortalSetting::pinMatches('apapun', ''))->toBeFalse()
        ->and(PortalSetting::pinMatches('', ''))->toBeFalse();
});
