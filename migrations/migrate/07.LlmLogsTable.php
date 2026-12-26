<?php

/**
 * AIを呼んだ記録（llm_logs）のテーブル。1人1日の上限の判定にも使う。
 */
class LlmLogsTable {
    /**
     * テーブルを作るSQLを返す。
     *
     * @return string CREATE TABLE文
     */
    public function getSql(): string {
        return "CREATE TABLE IF NOT EXISTS llm_logs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            purpose VARCHAR(50) NOT NULL,
            provider VARCHAR(50) NOT NULL,
            input_tokens INT UNSIGNED NULL,
            output_tokens INT UNSIGNED NULL,
            result VARCHAR(50) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_llm_logs_created_at (created_at),
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin";
    }
}
