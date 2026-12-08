<?php
include __DIR__ . '/../config/database.php';
class AuthController
{

  public static function showRegister(int $t)
  {
    if ($t == 1) {
      Flight::render('auth/register', [
        'values' => ['nom' => '', 'prenom' => '', 'email' => ''],
        'errors' => ['nom' => '', 'prenom' => '', 'email' => ''],
        'success' => false
      ]);
    } else {
      Flight::render('auth/login', [
        'values' => ['nom' => '', 'prenom' => '', 'password' => ''],
        'errors' => ['prenom' => '', 'email' => '', 'password' => ''],
      ]);
    }
  }

  public static function validateRegisterAjax(int $type)
  {
    header('Content-Type: application/json; charset=utf-8');

    try {
      $pdo = Flight::db();
      $repo = new UserRepository($pdo);

      $req = Flight::request();

      $input = [
        'prenom' => $req->data->prenom,
        'email' => $req->data->email,
      ];

      $res = Validator::validateRegister($type, $input, $repo);

      Flight::json([
        'ok' => $res['ok'],
        'errors' => $res['errors'],
        'values' => $res['values']
      ]);
    } catch (Throwable $e) {
      http_response_code(500);
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'Erreur serveur lors de la validation.'],
        'values' => []
      ]);
    }
  }

  public static function postRegister(int $type)
  {
    $pdo = Flight::db();
    $repo = new UserRepository($pdo);
    $svc = new UserService($repo);

    $req = Flight::request();

    $input = [
      'prenom' => $req->data->prenom,
      'email' => $req->data->email
    ];

    $res = Validator::validateRegister($type, $input, $repo);

    if ($res['ok']) {
      if ($type === 1) {
        $t=$svc->check_log($res['values']);
        // Stockage session AVANT render
        $_SESSION['user'] = [
          'prenom' => $res['values']['prenom'],
          'email' => $res['email'] ?? null,
          'id' => $t
        ];

        // Sécurité
        session_regenerate_id(true);

        // Render de la page register avec message succès
        Flight::render('auth/register', [
          'values' => [
            'nom' => '',
            'prenom' => '',
            'email' => '',
          ],
          'errors' => [
            'nom' => '',
            'prenom' => '',
            'email' => '',
          ],
          'success' => true
        ]);

        return;
      } else if ($type === 2) {
        $svc->check_log($res['values']);
        $_SESSION['user'] = [
          'prenom' => $res['user'],
          'email' => $res['email'] ?? null
        ];
        // Sécurité recommandée
        session_regenerate_id(true);

        // 🔁 Redirection vers /home
       Flight::redirect(BASE_URL . '/home.php');

      }

    } else {
      if ($type === 1) {
        Flight::render('auth/register', [
          'values' => $res['values'],
          'errors' => $res['errors'],
          'success' => false
        ]);
        return;
      } else if ($type === 2) {
        Flight::render('auth/login', [
          'values' => $res['values'],
          'errors' => $res['errors'],
          'success' => false
        ]);
        return;
      }
    }
  }
}
