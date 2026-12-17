<?php
namespace App\Models;

use App\Core\Model;

class PasswordReset extends Model {
    public function createResetToken(string $email, string $tokenHash): void {
        $this->beginTransaction();
        try {
            $this->execute(
                "DELETE FROM password_resets WHERE email = :email OR het_han <= NOW()",
                [':email' => $email]
            );
            $this->query(
                "INSERT INTO password_resets (email, token, het_han, ngay_tao)
                 VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())",
                [':email' => $email, ':token' => $tokenHash]
            );
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function hasValidToken(string $tokenHash): bool {
        return $this->fetch(
            "SELECT id FROM password_resets
             WHERE token = :token AND het_han > NOW()
             LIMIT 1",
            [':token' => $tokenHash]
        ) !== null;
    }

    public function removeResetToken(string $tokenHash): bool {
        return $this->execute(
            "DELETE FROM password_resets WHERE token = :token",
            [':token' => $tokenHash]
        );
    }

    public function resetPassword(string $tokenHash, string $newPassword): bool {
        $this->beginTransaction();
        try {
            $reset = $this->fetch(
                "SELECT p.email, u.id AS user_id
                 FROM password_resets p
                 JOIN nguoi_dung u ON u.email = p.email
                 WHERE p.token = :token AND p.het_han > NOW()
                 LIMIT 1
                 FOR UPDATE",
                [':token' => $tokenHash]
            );

            if (!$reset) {
                $this->rollBack();
                return false;
            }

            $this->query(
                "UPDATE nguoi_dung SET mat_khau = :password WHERE id = :user_id",
                [
                    ':password' => password_hash($newPassword, PASSWORD_BCRYPT),
                    ':user_id'  => (int)$reset['user_id']
                ]
            );
            $this->execute(
                "DELETE FROM password_resets WHERE email = :email",
                [':email' => $reset['email']]
            );
            $this->commit();
            return true;
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
