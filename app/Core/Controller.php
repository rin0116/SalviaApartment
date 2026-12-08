<?php

abstract class Controller
{
    protected function render($view, array $data = [])
    {
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/' . $view . '.php';
    }

    protected function redirect($url)
    {
        Response::redirect($url);
    }

    protected function e($value)
    {
        return Response::e($value);
    }
}
