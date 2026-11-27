<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Api::dispatch/health');
$routes->setAutoRoute(false);
$routes->match(['GET','POST','PATCH','DELETE','PUT','OPTIONS'],'api/(:any)','Api::dispatch/$1');
