<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('/login', 'Auth::login');
$routes->post('/login', 'Auth::attempt');
$routes->post('/logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('reactors', 'Reactor::index');
    $routes->get('reactors/create', 'Reactor::create');
    $routes->post('reactors', 'Reactor::store');
    $routes->get('reactors/(:num)', 'Reactor::show/$1');
    $routes->get('reactors/(:num)/edit', 'Reactor::edit/$1');
    $routes->post('reactors/(:num)', 'Reactor::update/$1');
    $routes->post('reactors/(:num)/deactivate', 'Reactor::deactivate/$1');
    $routes->get('observations', 'Observation::index');
    $routes->get('observations/create', 'Observation::create');
    $routes->post('observations', 'Observation::store');
    $routes->get('observations/context', 'Observation::context');
    $routes->get('observations/(:num)', 'Observation::show/$1');
    $routes->get('observations/(:num)/edit', 'Observation::edit/$1');
    $routes->post('observations/(:num)', 'Observation::update/$1');
    $routes->post('observations/(:num)/deactivate', 'Observation::deactivate/$1');
    $routes->get('feed', 'Feed::index');
    $routes->get('feed/create', 'Feed::create');
    $routes->post('feed', 'Feed::store');
    $routes->get('feed/summaries', 'Feed::summaries');
    $routes->get('feed/(:num)', 'Feed::show/$1');
    $routes->get('feed/(:num)/edit', 'Feed::edit/$1');
    $routes->post('feed/(:num)', 'Feed::update/$1');
    $routes->post('feed/(:num)/deactivate', 'Feed::deactivate/$1');
    $routes->get('analytics', 'Analytics::index');
    $routes->get('reports', 'Reports::index');
    $routes->get('reports/pdf', 'Reports::pdf');
    $routes->get('reports/xlsx', 'Reports::xlsx');
    $routes->get('settings/research', 'ResearchSettings::edit');
    $routes->post('settings/research', 'ResearchSettings::update');
});
