<?php

/**
 * 避けたい食材（avoided_ingredients）のテーブル。
 */
class AvoidedIngredientsTable {
    /**
     * テーブルを作るSQLを返す。
     *
     * @return string CREATE TABLE文
     */
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS avoided_ingredients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            kind ENUM('allergy', 'dislike') NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_avoided_ingredients_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
