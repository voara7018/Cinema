<?php
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

$router->group('', function(Router $router) use ($app) {
	$router->get('/', function() {
		header('Content-Type: text/plain; charset=UTF-8');
		echo 'Hello World';
	});
}, [ SecurityHeadersMiddleware::class ]);
