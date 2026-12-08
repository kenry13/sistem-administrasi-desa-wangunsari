<?php

use App\Models\Surat\SuratTracking;
use LogicException;

test('tracking cannot be updated', function () {
    $tracking = SuratTracking::factory()->create();

    expect(fn () => $tracking->update(['keterangan' => 'Diubah']))
        ->toThrow(LogicException::class, 'Surat tracking tidak dapat diubah.');

    expect($tracking->fresh()->keterangan)->toBe('Surat dibuat');
});

test('tracking cannot be deleted', function () {
    $tracking = SuratTracking::factory()->create();

    expect(fn () => $tracking->delete())
        ->toThrow(LogicException::class, 'Surat tracking tidak dapat dihapus.');

    $this->assertModelExists($tracking);
});

test('tracking has no updated at timestamp', function () {
    expect(SuratTracking::UPDATED_AT)->toBeNull();
    expect((new SuratTracking)->usesTimestamps())->toBeTrue();
});
