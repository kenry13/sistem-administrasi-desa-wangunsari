<?php

use App\Models\Rt;
use App\Models\Rw;

test('rt belongs to rw', function () {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();

    $rt->load('rw');

    expect($rt->rw->is($rw))->toBeTrue();
});
