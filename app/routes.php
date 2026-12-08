<?php

Flight::route('GET /', function (): void {
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Taxi-brousse</title></head><body>'
            . '<main><h1>Bienvenue sur Taxi-brousse</h1>'
            . '<p>Application en cours de préparation avec FlightPHP.</p></main>'
            . '</body></html>';
});
