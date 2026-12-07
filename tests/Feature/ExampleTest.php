<?php

test('home page returns successful response', function (): void {
    $this->get('/')->assertOk();
});
