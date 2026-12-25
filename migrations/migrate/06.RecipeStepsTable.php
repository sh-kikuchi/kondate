<?php

/**
 * Class RecipeStepsTable
 *
 * Steps of a recipe. Links have none.
 */
class RecipeStepsTable {
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS recipe_steps (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            recipe_id INT UNSIGNED NOT NULL,
            step_no TINYINT UNSIGNED NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_recipe_steps_step_no (recipe_id, step_no),
            FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
