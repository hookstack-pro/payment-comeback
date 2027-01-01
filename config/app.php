<?php
/**
 * Application configuration: the service providers, in boot order.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use RenewSteady\Providers\AdminServiceProvider;
use RenewSteady\Providers\AppServiceProvider;
use RenewSteady\Providers\AssetServiceProvider;
use RenewSteady\Providers\RecoveryServiceProvider;
use RenewSteady\Providers\RouteServiceProvider;
use RenewSteady\Providers\SchedulerServiceProvider;

return array(
	'name'      => 'RenewSteady',
	'providers' => array(
		AppServiceProvider::class,
		RecoveryServiceProvider::class,
		RouteServiceProvider::class,
		AdminServiceProvider::class,
		AssetServiceProvider::class,
		SchedulerServiceProvider::class,
	),
);
