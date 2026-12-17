<?php

declare(strict_types=1);

test('the application home page returns a successful response', function (): void {
    $this->get('/')->assertOk();
});
