<?php

/**
 * Class IngredientsTable
 *
 * Staples and prices. Not a list of every ingredient.
 *
 * All tables use utf8mb4_0900_bin: the default collation treats "こま" and
 * "ごま" as the same word, which would break the allergy check.
 */
class IngredientsTable {
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS ingredients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            is_staple TINYINT(1) NOT NULL DEFAULT 0,
            reference_price INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ingredients_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
