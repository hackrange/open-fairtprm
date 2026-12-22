<?php
/**
 * Application Bootstrap - The "Turn Everything On" File
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the file that gets the party started. Every page in the app includes
 * this at the top, and it sets up the autoloader, error handlers, security headers,
 * session management, timezone, and a bunch of helper functions. If you're looking
 * at this file, you're either debugging something fundamental or you're the new dev
 * trying to understand how the app boots. Either way, welcome. Read carefully --
 * the order of operations here matters more than you'd think.
 */

// Helper functions, by subject, in includes/init/. They load before anything else, as they did when they were
// declared in this file (PHP declared them before the first line ran): other files carry if (!function_exists())
// fallbacks for some of them, e(), and those must never win.
require_once __DIR__ . '/init/access.php';
require_once __DIR__ . '/init/core.php';
require_once __DIR__ . '/init/risk.php';
require_once __DIR__ . '/init/ui.php';

// Log everything but show nothing to the user. Because stack traces in production
// are basically a treasure map for hackers.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Define path constants so the rest of the app doesn't have to guess where things are.
// Using these instead of relative paths keeps everything sane when files include each other.
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
if (!defined('INCLUDES_PATH')) {
    define('INCLUDES_PATH', APP_ROOT . '/includes');
}
if (!defined('CLASSES_PATH')) {
    define('CLASSES_PATH', APP_ROOT . '/includes/classes');
}
if (!defined('CONFIG_PATH')) {
    define('CONFIG_PATH', APP_ROOT . '/config');
}

/**
 * Autoloader -- the lazy programmer's best friend.
 * When PHP encounters an unknown class name, this function tries to find it
 * in the classes directory. No more massive require_once blocks at the top of files.
 * If the class file exists, load it. If not, return false and let PHP
 * throw its "Class not found" tantrum.
 */
spl_autoload_register(function ($className) {
    $classFile = CLASSES_PATH . '/' . $className . '.php';

    if (file_exists($classFile)) {
        require_once $classFile;
        return true;
    }

    return false;
});

/**
 * Procedural helpers that aren't classes (so the autoloader won't find them).
 * Loaded eagerly here so every page and API has them available.
 */
require_once INCLUDES_PATH . '/contact-fields.php';

/**
 * Global exception handler -- catches anything that nobody else bothered to catch.
 * In debug mode: shows the full error and stack trace (developer-friendly).
 * In production: shows a polite "something broke" message (user-friendly, hacker-unfriendly).
 * Either way, the full details go to error_log because that's where they belong.
 */
set_exception_handler(function ($exception) {
    error_log('Uncaught exception: ' . $exception->getMessage());
    error_log('Stack trace: ' . $exception->getTraceAsString());

    if (Config::getInstance()->get('app.debug', false)) {
        // Debug mode: show the developer everything. Yes, everything.
        echo '<h1>Application Error</h1>';
        echo '<p>' . htmlspecialchars($exception->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($exception->getTraceAsString()) . '</pre>';
    } else {
        // Production: "We're sorry, Dave. I'm afraid I can't do that."
        http_response_code(500);
        echo '<h1>An error occurred</h1>';
        echo '<p>Please contact the system administrator.</p>';
    }
    exit;
});

/**
 * Global error handler -- converts PHP errors into exceptions (in debug mode)
 * or just logs them (in production). The error_reporting() check respects the
 * @ error suppression operator, which we probably shouldn't be using but
 * definitely are somewhere in this codebase.
 */
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    // If the error was suppressed with @, don't handle it
    if (!(error_reporting() & $errno)) {
        return false;
    }

    error_log("Error [$errno]: $errstr in $errfile on line $errline");

    // In debug mode, promote errors to exceptions so they're impossible to ignore
    if (Config::getInstance()->get('app.debug', false)) {
        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    return true;
});

// ============================================================================
// Core initialization -- Config, Security Headers, and Session
// If any of this fails, the app can't run. Period.
// ============================================================================
try {
    // Load app config and set the timezone (defaults to Eastern if not configured)
    $config = Config::getInstance();
    date_default_timezone_set($config->get('app.timezone', 'America/New_York'));

    // Set security headers (CSP, X-Frame-Options, etc.) before any output
    $security = Security::getInstance();
    $security->setSecurityHeaders();

    // Boot up the session manager and clean up any expired sessions
    // (because leaving stale sessions around is just sloppy)
    // embed-auth.php defines SKIP_SESSION_INIT and starts its own session.
    if (!defined('SKIP_SESSION_INIT')) {
        $session = Session::getInstance();
        $session->cleanupOldSessions();
        // A session is a copy of the account: check it against the account on every web request (deactivated,
        // departed, password changed, admin rights removed). See AuthSession::revalidateSession().
        if (PHP_SAPI !== 'cli' && $session->get('authenticated', false) === true) Auth::getInstance()->revalidateSession();
    }

} catch (Throwable $e) {
    // If we can't even initialize, something is fundamentally broken.
    // Log it and die with a helpful-ish message.
    error_log('Initialization error: ' . $e->getMessage());
    die('Application initialization failed. Please check the configuration.');
}

// ============================================================================
// Helper Functions -- Global utilities available everywhere in the app.
// These are the "use 'em a million times" functions that save keystrokes.
// ============================================================================

// The helpers are loaded first thing at the top of this file (see there).

if (PHP_SAPI !== 'cli' && !defined('SKIP_THEME_MODE') && !defined('SKIP_SESSION_INIT')
    && in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)
    && realpath(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? ''))) === realpath(APP_ROOT)
    && userThemeMode() !== 'light') {
    ob_start('themeModeFilter', 8192);
}
