<?php

/**
 * 使う人（users）のテーブル。
 *
 * ほかのテーブルから参照するので、最初に作る。
 */
class UsersTable {
    /**
     * テーブルを作るSQLを返す。
     *
     * @return string CREATE TABLE文
     */
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            login_name VARCHAR(30) NOT NULL,
            display_name VARCHAR(50) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            failed_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_users_login_name (login_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
