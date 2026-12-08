<?php
class HomeController {
    public function showHome() {
        Flight::render('pages/home', []);
    }
}