<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/fonction/util.php';

Flight::route('GET /', function(){
    checkRedirect('home');
});

Flight::route('GET /register', function(){
    AuthController::showRegister(1);});
Flight::route('GET /login', function(){
    AuthController::showRegister(2);});
Flight::route('GET /home', function () {
    checkRedirect('home');
});

Flight::route('GET /message', function(){
    MessageController::showMessage();
});
Flight::route('POST /register', function(){
    AuthController::postRegister(1);});
Flight::route('POST /login', function(){
    AuthController::postRegister(2);});
Flight::route('POST /api/validate/register', function(){
    AuthController::validateRegisterAjax(1);});
Flight::route('GET /logout',function(){
    logout();
});
Flight::route('POST /sendMessage', function(){
    MessageController::sendMessage();
});
