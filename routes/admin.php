<?php
/**
 * REST routes of the admin screens.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use RenewSteady\Http\Controllers\LogController;
use RenewSteady\Http\Controllers\OverviewController;
use RenewSteady\Http\Controllers\RetryController;
use RenewSteady\Http\Controllers\SettingsController;
use RenewSteady\Support\Facades\Route;

$renewsteady_admin = array( 'nonce', 'can:manage_woocommerce' );

Route::get( 'overview', array( OverviewController::class, 'index' ) )->middleware( $renewsteady_admin );
Route::get( 'failures', array( OverviewController::class, 'failures' ) )->middleware( $renewsteady_admin );
Route::get( 'retries', array( RetryController::class, 'index' ) )->middleware( $renewsteady_admin );
Route::put( 'retries', array( RetryController::class, 'update' ) )->middleware( $renewsteady_admin );
Route::get( 'logs', array( LogController::class, 'index' ) )->middleware( $renewsteady_admin );
Route::delete( 'logs', array( LogController::class, 'clear' ) )->middleware( $renewsteady_admin );
Route::get( 'settings', array( SettingsController::class, 'index' ) )->middleware( $renewsteady_admin );
Route::put( 'settings', array( SettingsController::class, 'update' ) )->middleware( $renewsteady_admin );
