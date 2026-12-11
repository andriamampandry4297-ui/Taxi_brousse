<?php

final class PasswordReset
{
    private const TOKEN_LIFETIME_MINUTES = 30;
    private const MAX_REQUESTS_PER_HOUR = 3;

    public function __construct(private PDO $db)
    {
    }

    public function request(string $email): ?string
    {
        $email = strtolower(trim($email));
        $emailHash = hash('sha256', $email);
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowString = $now->format('Y-m-d H:i:s');
        $cutoff = $now->modify('-1 hour')->format('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $deleteOldRequests = $this->db->prepare(
                'DELETE FROM password_reset_requests WHERE requested_at < :cutoff'
            );
            $deleteOldRequests->execute(['cutoff' => $cutoff]);

            $countRequests = $this->db->prepare(
                'SELECT COUNT(*) FROM password_reset_requests '
                . 'WHERE email_hash = :email_hash AND requested_at >= :cutoff'
            );
            $countRequests->execute(['email_hash' => $emailHash, 'cutoff' => $cutoff]);
            if ((int) $countRequests->fetchColumn() >= self::MAX_REQUESTS_PER_HOUR) {
                $this->db->commit();
                return null;
            }

            $recordRequest = $this->db->prepare(
                'INSERT INTO password_reset_requests (email_hash, requested_at) '
                . 'VALUES (:email_hash, :requested_at)'
            );
            $recordRequest->execute(['email_hash' => $emailHash, 'requested_at' => $nowString]);

            $findUser = $this->db->prepare(
                'SELECT id FROM utilisateurs WHERE email = :email COLLATE NOCASE LIMIT 1'
            );
            $findUser->execute(['email' => $email]);
            $userId = $findUser->fetchColumn();
            if ($userId === false) {
                $this->db->commit();
                return null;
            }

            $token = bin2hex(random_bytes(32));
            $deletePreviousTokens = $this->db->prepare(
                'DELETE FROM password_reset_tokens WHERE user_id = :user_id'
            );
            $deletePreviousTokens->execute(['user_id' => $userId]);

            $insertToken = $this->db->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) '
                . 'VALUES (:user_id, :token_hash, :expires_at, :created_at)'
            );
            $insertToken->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => $now->modify('+' . self::TOKEN_LIFETIME_MINUTES . ' minutes')->format('Y-m-d H:i:s'),
                'created_at' => $nowString,
            ]);

            $this->db->commit();
            return $token;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function isValid(string $token): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT 1 FROM password_reset_tokens '
            . 'WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now LIMIT 1'
        );
        $stmt->execute([
            'token_hash' => hash('sha256', $token),
            'now' => gmdate('Y-m-d H:i:s'),
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function reset(string $token, string $password): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $tokenHash = hash('sha256', $token);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $findToken = $this->db->prepare(
                'SELECT user_id FROM password_reset_tokens '
                . 'WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now LIMIT 1'
            );
            $findToken->execute(['token_hash' => $tokenHash, 'now' => $now]);
            $userId = $findToken->fetchColumn();
            if ($userId === false) {
                $this->db->commit();
                return false;
            }

            $claimToken = $this->db->prepare(
                'UPDATE password_reset_tokens SET used_at = :used_at '
                . 'WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now'
            );
            $claimToken->execute([
                'used_at' => $now,
                'token_hash' => $tokenHash,
                'now' => $now,
            ]);
            if ($claimToken->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $updatePassword = $this->db->prepare(
                'UPDATE utilisateurs SET mot_de_passe_hash = :password_hash WHERE id = :user_id'
            );
            $updatePassword->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => $userId,
            ]);

            $invalidateOtherTokens = $this->db->prepare(
                'UPDATE password_reset_tokens SET used_at = :used_at '
                . 'WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidateOtherTokens->execute(['used_at' => $now, 'user_id' => $userId]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
