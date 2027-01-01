<?php
/**
 * Application configuration: the service providers, in boot order.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Providers\AdminServiceProvider;
use PaymentComeback\Providers\AppServiceProvider;
use PaymentComeback\Providers\AssetServiceProvider;
use PaymentComeback\Providers\RecoveryServiceProvider;
use PaymentComeback\Providers\RouteServiceProvider;
use PaymentComeback\Providers\SchedulerServiceProvider;

return array(
	'name'      => 'Payment Comeback',
	'providers' => array(
		AppServiceProvider::class,
		RecoveryServiceProvider::class,
		RouteServiceProvider::class,
		AdminServiceProvider::class,
		AssetServiceProvider::class,
		SchedulerServiceProvider::class,
	),
);
