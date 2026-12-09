<?php

test('главная перенаправляет на дашборд', function () {
    $this->get('/')->assertRedirect('/dashboard');
});
