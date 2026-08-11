<?php

test('the root url sends visitors to the login screen', function () {
    $this->get('/')->assertRedirect(route('login'));
});
