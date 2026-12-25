<?php

/**
 * Class AvoidedWordsTable
 *
 * Words judged as "ng" or "ok" for one avoided ingredient.
 */
class AvoidedWordsTable {
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS avoided_words (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            avoided_ingredient_id INT UNSIGNED NOT NULL,
            word VARCHAR(100) NOT NULL,
            verdict ENUM('ng', 'ok') NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_avoided_words_word (avoided_ingredient_id, word),
            FOREIGN KEY (avoided_ingredient_id) REFERENCES avoided_ingredients (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
