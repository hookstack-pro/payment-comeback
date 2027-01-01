<?php
/**
 * REST routes of the admin screens.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Http\Controllers\LogController;
use PaymentComeback\Http\Controllers\OverviewController;
use PaymentComeback\Http\Controllers\RetryController;
use PaymentComeback\Http\Controllers\SettingsController;
use PaymentComeback\Support\Facades\Route;

$payment_comeback_admin = array( 'nonce', 'can:manage_woocommerce' );

Route::get( 'overview', array( OverviewController::class, 'index' ) )->middleware( $payment_comeback_admin );
Route::get( 'failures', array( OverviewController::class, 'failures' ) )->middleware( $payment_comeback_admin );
Route::get( 'retries', array( RetryController::class, 'index' ) )->middleware( $payment_comeback_admin );
Route::put( 'retries', array( RetryController::class, 'update' ) )->middleware( $payment_comeback_admin );
Route::get( 'logs', array( LogController::class, 'index' ) )->middleware( $payment_comeback_admin );
Route::delete( 'logs', array( LogController::class, 'clear' ) )->middleware( $payment_comeback_admin );
Route::get( 'settings', array( SettingsController::class, 'index' ) )->middleware( $payment_comeback_admin );
Route::put( 'settings', array( SettingsController::class, 'update' ) )->middleware( $payment_comeback_admin );
