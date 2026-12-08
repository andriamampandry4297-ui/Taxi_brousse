<?php
class UserService
{
  private $repo;
  public function __construct(UserRepository $repo)
  {
    $this->repo = $repo;
  }

  public function register(array $values)
  {
    // $hash = password_hash((string) $plainPassword, PASSWORD_DEFAULT);
    return $this->repo->create(
      $values['prenom'],
      $values['email']
    );
  }
  public function check_log(array $values): array|string
  {
    // $hash = password_hash((string) $plainPassword, PASSWORD_DEFAULT);
    return $this->repo->log($values['prenom'], $values['email']);
  }

  public function Allconversation(int $userId): array
  {
    return $this->repo->getConversationByUserId($userId);
  }

  public function sendingMessage(array $input): bool|string{
    return $this->repo->addMessage($input); 
  }
}