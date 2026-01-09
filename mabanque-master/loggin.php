<?php
class Logger {
    private static $logFile = 'logs/app.log';
    
    public static function log($message, $level = 'INFO') {
        $logMessage = date('[Y-m-d H:i:s]') . " [$level] " . $message . PHP_EOL;
        file_put_contents(self::$logFile, $logMessage, FILE_APPEND);
    }
    
    public static function logTransaction($userId, $action, $details) {
        self::log("Transaction - User: $userId, Action: $action, Details: " . json_encode($details));
    }
    
    public static function logError($error, $file, $line) {
        self::log("Error in $file:$line - $error", 'ERROR');
    }
}

// Enregistrer les erreurs PHP
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    Logger::logError($errstr, $errfile, $errline);
});
?>