<?php
declare(strict_types=1);

use App\Controllers\Api\Account\AvatarController as ApiAvatarController;
use App\Controllers\Api\Auth\AuthApiController;
use App\Controllers\Api\OAuth\OAuthController;
use App\Controllers\Api\Services\ServiceSelectionController;
use App\Controllers\Pages\Admin\BillingController as AdminBillingController;
use App\Controllers\Pages\Admin\CatalogueController as AdminCatalogueController;
use App\Controllers\Pages\Admin\ClientController as AdminClientController;
use App\Controllers\Pages\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Pages\Admin\RequestController as AdminRequestController;
use App\Controllers\Pages\Admin\ServiceManagementController;
use App\Controllers\Pages\Admin\SettingsController;
use App\Controllers\Pages\Auth\AdminLoginController;
use App\Controllers\Pages\Auth\ForgotPasswordController;
use App\Controllers\Pages\Auth\LoginController;
use App\Controllers\Pages\Auth\RegisterCompleteController;
use App\Controllers\Pages\Auth\RegisterController;
use App\Controllers\Pages\Auth\ResetPasswordController;
use App\Controllers\Pages\Auth\VerifyController;
use App\Controllers\Pages\Client\AccountController as ClientAccountController;
use App\Controllers\Pages\Client\BillingController as ClientBillingController;
use App\Controllers\Pages\Client\CompanyProfileController as ClientCompanyProfileController;
use App\Controllers\Pages\Client\DashboardController as ClientDashboardController;
use App\Controllers\Pages\Client\DocumentsController as ClientDocumentsController;
use App\Controllers\Pages\Client\MessagesController as ClientMessagesController;
use App\Controllers\Pages\Client\NotificationsController as ClientNotificationsController;
use App\Controllers\Pages\Client\RequestController as ClientRequestController;
use App\Controllers\Pages\Client\ServiceController;
use App\Controllers\Pages\PublicSite\BookingController;
use App\Controllers\Pages\PublicSite\ExploreServicesController;
use App\Controllers\Pages\PublicSite\ServiceDetailController;
use App\Controllers\Pages\PublicSite\ServiceEntryController;
use App\Controllers\Pages\PublicSite\SitePagesController;
use App\Controllers\Pages\PublicSite\SslcommerzCallbackController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

// Public marketing pages stay DB-free (app: false).
Router::get('/', [SitePagesController::class, 'home'], [], 'home');
Router::get('/about', [SitePagesController::class, 'about'], [], 'about');
Router::get('/services', [SitePagesController::class, 'services'], [], 'services');
Router::get('/team', [SitePagesController::class, 'team'], [], 'team');
Router::get('/contact', [SitePagesController::class, 'contact'], [], 'contact');
Router::get('/privacy', [SitePagesController::class, 'privacy'], [], 'privacy');
Router::get('/terms', [SitePagesController::class, 'terms'], [], 'terms');
Router::get('/book', [BookingController::class, 'handle'], [], 'book');
Router::get('/explore-services', [ExploreServicesController::class, 'handle'], [], 'explore-services', true);
// Service detail content lives in the database, so these pages load the app bootstrap.
Router::get('/services/{slug}', [ServiceDetailController::class, 'handle'], [], 'service.detail', true);
Router::post('/services/request', [ServiceEntryController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
Router::get('/payment/sslcommerz/callback', [SslcommerzCallbackController::class, 'handle'], [], '', true);
Router::post('/payment/sslcommerz/callback', [SslcommerzCallbackController::class, 'handle'], [], '', true);

// Auth pages: signed-in users are sent to their portal by the group middleware.
Router::group('', [[GuestMiddleware::class, 'redirectIfSignedIn']], static function (): void {
    Router::get('/login', [LoginController::class, 'handle'], [], 'login', true);
    Router::get('/admin-login', [AdminLoginController::class, 'handle'], [], 'admin-login', true);
    Router::get('/register', [RegisterController::class, 'handle'], [], 'register', true);
    Router::get('/register/complete', [RegisterCompleteController::class, 'handle'], [], 'register.complete', true);
    Router::get('/forgot-password', [ForgotPasswordController::class, 'handle'], [], 'forgot-password', true);
    Router::get('/reset-password', [ResetPasswordController::class, 'handle'], [], 'reset-password', true);
    Router::get('/verify', [VerifyController::class, 'handle'], [], 'verify', true);
});

Router::group('/client', [[AuthMiddleware::class, 'requireClient']], static function (): void {
    Router::get('/dashboard', [ClientDashboardController::class, 'handle'], [], 'client.dashboard', true);
    Router::get('/services', [ServiceController::class, 'handle'], [], 'client.services', true);
    Router::get('/services/{slug}', [ServiceController::class, 'handle'], [], 'client.service', true);
    Router::get('/requests', [ClientRequestController::class, 'index'], [], 'client.requests', true);
    Router::get('/requests/new', [ClientRequestController::class, 'create'], [], 'client.requests.new', true);
    Router::post('/requests/new', [ClientRequestController::class, 'store'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/requests/{id}', [ClientRequestController::class, 'show'], [], 'client.request', true);
    Router::post('/requests/{id}/messages', [ClientRequestController::class, 'message'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/requests/{id}/documents', [ClientRequestController::class, 'upload'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/requests/{id}/documents/{documentId}', [ClientRequestController::class, 'download'], [], '', true);
    Router::post('/requests/{id}/invoices/{invoiceId}/pay', [ClientBillingController::class, 'submitManual'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/requests/{id}/invoices/{invoiceId}/checkout', [ClientBillingController::class, 'checkout'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/billing', [ClientBillingController::class, 'index'], [], 'client.billing', true);
    Router::get('/profile', [ClientCompanyProfileController::class, 'index'], [], 'client.profile', true);
    Router::post('/profile', [ClientCompanyProfileController::class, 'update'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/documents', [ClientDocumentsController::class, 'index'], [], 'client.documents', true);
    Router::post('/documents', [ClientDocumentsController::class, 'upload'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/messages', [ClientMessagesController::class, 'index'], [], 'client.messages', true);
    Router::get('/notifications', [ClientNotificationsController::class, 'index'], [], 'client.notifications', true);
    Router::post('/notifications/read', [ClientNotificationsController::class, 'markRead'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/settings', [ClientAccountController::class, 'index'], [], 'client.settings', true);
    Router::post('/settings/profile', [ClientAccountController::class, 'update'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/settings/password', [ClientAccountController::class, 'password'], [[CsrfMiddleware::class, 'require']], '', true);
});

Router::group('/admin', [[AuthMiddleware::class, 'requireAdmin']], static function (): void {
    Router::get('/dashboard', [AdminDashboardController::class, 'handle'], [], 'admin.dashboard', true);
    Router::get('/services', [ServiceManagementController::class, 'handle'], [], 'admin.services', true);
    Router::post('/services', [ServiceManagementController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/services/{id}', [ServiceManagementController::class, 'workspace'], [], 'admin.service.workspace', true);
    Router::post('/services/{id}', [ServiceManagementController::class, 'workspaceAction'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/settings', [SettingsController::class, 'handle'], [], 'admin.settings', true);
    Router::post('/settings', [SettingsController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/clients', [AdminClientController::class, 'handle'], [], 'admin.clients', true);
    Router::post('/clients', [AdminClientController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/catalogue', [AdminCatalogueController::class, 'handle'], [], 'admin.catalogue', true);
    Router::post('/catalogue', [AdminCatalogueController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/billing', [AdminBillingController::class, 'index'], [], 'admin.billing', true);
    Router::post('/billing', [AdminBillingController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/requests/{id}', [AdminRequestController::class, 'show'], [], 'admin.request', true);
    Router::post('/requests/{id}', [AdminRequestController::class, 'update'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::get('/requests/{id}/documents/{documentId}', [AdminRequestController::class, 'download'], [], '', true);
});

Router::group('/api', [], static function (): void {
    Router::post('/auth/login', [AuthApiController::class, 'login'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/logout', [AuthApiController::class, 'logout'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/register', [AuthApiController::class, 'register'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/reset-password', [AuthApiController::class, 'resetPassword'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/verify', [AuthApiController::class, 'verify'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/resend-verification', [AuthApiController::class, 'resendVerification'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/auth/complete-oauth', [AuthApiController::class, 'completeOAuth'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/services/select', [ServiceSelectionController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);
    Router::post('/account/avatar', [ApiAvatarController::class, 'handle'], [[CsrfMiddleware::class, 'require']], '', true);

    // OAuth is a top-level redirect flow; the provider callbacks keep their
    // registered /api/oauth/{provider}/callback.php path (see Router::dispatch).
    Router::get('/oauth/{provider}/start', [OAuthController::class, 'start'], [], '', true);
    Router::get('/oauth/{provider}/callback', [OAuthController::class, 'callback'], [], '', true);
    Router::post('/oauth/{provider}/callback', [OAuthController::class, 'callback'], [], '', true);
});
