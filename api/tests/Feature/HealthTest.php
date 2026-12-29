<?php

it('responde o health check da API v1', function () {
    $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok']);
});
