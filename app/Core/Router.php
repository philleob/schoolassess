<?php
declare(strict_types=1);
namespace App\Core;
final class Router {
    private array $routes=[];
    public function get(string $name,callable $fn): void {$this->routes['GET'][$name]=$fn;}
    public function post(string $name,callable $fn): void {$this->routes['POST'][$name]=$fn;}
    public function dispatch(string $name,string $method): void { $fn=$this->routes[$method][$name]??null; if(!$fn){http_response_code(404); echo 'Page not found';return;} $fn(); }
}
