<?php

use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\DB;

test('session yang dibuat SIAKAD bisa dibaca', function () {
    config(['session.driver' => 'database', 'session.cookie' => 'ruangsekolah_session']);
    $user = buatGuru(buatSekolah('smpn1'), 'Pak Budi')['user'];
    $id = str_repeat('a', 40);

    // Bentuk baris persis seperti DatabaseSessionHandler SIAKAD (serialisasi json, guard "web").
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'last_activity' => time(),
        'payload' => base64_encode(json_encode(['_token' => str_repeat('t', 40), 'login_web_'.sha1(SessionGuard::class) => $user->id])),
    ]);

    $this->withCookie('ruangsekolah_session', $id)->get('http://hadir.ruangsekolah.test/smpn1')->assertOk()->assertSee('Pak Budi');
});

test('domain cookie mengikuti domain utama', function () {
    buatSekolah('smpn1');

    $cookie = $this->get('http://hadir.ruangsekolah.test/')->getCookie('XSRF-TOKEN', false);

    expect($cookie->getDomain())->toBe('.ruangsekolah.test');
});
