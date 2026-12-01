<?php

test('smoke: login, me, legacy endpoints with a token', function () {
    [$owner, $biz] = ownerWithBusiness(['phone' => '0711000111', 'password' => bcrypt('secret-pass-1')]);
    $r = $this->postJson('/api/v1/auth/login', ['phone' => '0711000111', 'password' => 'secret-pass-1', 'device_id' => 'device-abc-123', 'platform' => 'android']);
    if ($r->status() !== 201) { dump(substr($r->getContent(), 0, 1500)); }
    $r->assertCreated();
    $token = $r->json('data.token');
    $h = ['Authorization' => 'Bearer '.$token];
    $this->getJson('/api/v1/auth/me', $h)->assertOk()->assertJsonPath('data.business.businessid', $biz->businessid);
    $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('business.businessid', $biz->businessid);
    $this->getJson('/api/v1/nope', $h)->assertNotFound()->assertJsonPath('code', 'not_found');
});
