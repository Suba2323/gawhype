<?php

function saveFirebaseProfile(mysqli $connection, array $user, bool $signedIn = false): void
{
    $uid = (string) ($user['localId'] ?? '');
    $email = strtolower((string) ($user['email'] ?? ''));
    $name = trim((string) ($user['displayName'] ?? ''));
    $name = preg_match('/\A[^\p{Cc}]{1,120}\z/u', $name) ? $name : null;
    if ($uid === '' || strlen($uid) > 128 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new UnexpectedValueException('Firebase returned an invalid profile.');
    }

    $createdAt = filter_var($user['createdAt'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1000, 'max_range' => time() * 1000 + 60000],
    ]);
    $createdSeconds = $createdAt === false ? null : intdiv($createdAt, 1000);
    // An email collision must never update a row owned by another Firebase identity.
    $statement = $connection->prepare(
        'INSERT INTO users (firebase_uid, email, display_name, created_at, last_login_at)
         VALUES (?, ?, ?, COALESCE(FROM_UNIXTIME(?), CURRENT_TIMESTAMP), IF(?, CURRENT_TIMESTAMP, NULL))
         ON DUPLICATE KEY UPDATE
            email = IF(firebase_uid = VALUES(firebase_uid), VALUES(email), email),
            display_name = IF(firebase_uid = VALUES(firebase_uid), COALESCE(VALUES(display_name), display_name), display_name),
            last_login_at = IF(firebase_uid = VALUES(firebase_uid), COALESCE(VALUES(last_login_at), last_login_at), last_login_at)'
    );
    $statement->execute([$uid, $email, $name, $createdSeconds, (int) $signedIn]);
    $statement->close();

    $statement = $connection->prepare('SELECT 1 FROM users WHERE firebase_uid = ? AND email = ?');
    $statement->execute([$uid, $email]);
    $saved = $statement->get_result()->fetch_row();
    $statement->close();
    if (!$saved) {
        throw new RuntimeException('The Firebase identity conflicts with an existing local profile.');
    }
}
