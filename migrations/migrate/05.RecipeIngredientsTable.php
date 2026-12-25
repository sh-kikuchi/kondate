<?php

/**
 * Class RecipeIngredientsTable
 *
 * Matched with "ingredients" by name, so there is no foreign key to it.
 */
class RecipeIngredientsTable {
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS recipe_ingredients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            recipe_id INT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            quantity DECIMAL(8, 2) NULL,
            unit VARCHAR(20) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
