<?php

/**
 * 食材（ingredients）のテーブル。
 *
 * 使う人ごとの、常備品と値段の一覧で、すべての食材を登録する場所ではない。
 *
 * 文字の比べ方は、どのテーブルも utf8mb4_bin にする。MySQLの標準では
 * 「こま」と「ごま」が同じ言葉になり、アレルギーの判定を誤るため。
 * utf8mb4_0900_bin はMySQL 8だけのもので、公開先のMySQL 5.7やMariaDBでは使えない。
 */
class IngredientsTable {
    /**
     * テーブルを作るSQLを返す。
     *
     * @return string CREATE TABLE文
     */
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS ingredients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            is_staple TINYINT(1) NOT NULL DEFAULT 0,
            reference_price INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ingredients_name (user_id, name),
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin";
    }
}
