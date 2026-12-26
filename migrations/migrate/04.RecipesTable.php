<?php

/**
 * 使う人ごとの、レシピ（recipes）のテーブル。AIが作ったものと、お気に入りリンクを入れる。
 */
class RecipesTable {
    /**
     * テーブルを作るSQLを返す。
     *
     * @return string CREATE TABLE文
     */
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS recipes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            type ENUM('ai', 'link') NOT NULL,
            title VARCHAR(200) NOT NULL,
            difficulty ENUM('simple', 'normal') NULL,
            minutes SMALLINT UNSIGNED NULL,
            servings TINYINT UNSIGNED NULL,
            url VARCHAR(2048) NULL,
            site_name VARCHAR(200) NULL,
            memo TEXT NULL,
            is_saved TINYINT(1) NOT NULL DEFAULT 0,
            can_batch_cook TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
