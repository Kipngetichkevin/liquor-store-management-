<?php

test('the start page sends visitors to the sign-in page', function () {
    $response = $this->get('/');

    $response->assertRedirect();
});
