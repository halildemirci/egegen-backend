<?php

test('the root route is not exposed on the api only build', function () {
    $this->get('/')->assertNotFound();
});
