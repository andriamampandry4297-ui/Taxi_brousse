<?php

Flight::route('GET /api/v1/voyages', [ApiVoyage::class, 'index']);
Flight::route('GET /api/v1/voyages/@id', [ApiVoyage::class, 'show']);

Flight::route('GET /api/v1/gares', [ApiGare::class, 'index']);
Flight::route('GET /api/v1/gares/@id', [ApiGare::class, 'show']);

Flight::route('GET /api/v1/trajets', [ApiTrajet::class, 'index']);
Flight::route('GET /api/v1/trajets/@id', [ApiTrajet::class, 'show']);

Flight::route('GET /api/v1/vehicules', [ApiVehicule::class, 'index']);
Flight::route('GET /api/v1/vehicules/@id', [ApiVehicule::class, 'show']);

Flight::route('GET /api/v1/chauffeurs', [ApiChauffeur::class, 'index']);
Flight::route('GET /api/v1/chauffeurs/@id', [ApiChauffeur::class, 'show']);

Flight::route('GET /api/v1/reservations', [ApiReservation::class, 'index']);
Flight::route('GET /api/v1/reservations/@id', [ApiReservation::class, 'show']);

Flight::route('GET /api/v1/clients', [ApiClient::class, 'index']);
Flight::route('GET /api/v1/clients/@id', [ApiClient::class, 'show']);
