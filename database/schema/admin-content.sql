CREATE TABLE IF NOT EXISTS denors_content_records (
 content_kind VARCHAR(24) CHARACTER SET ascii NOT NULL,
 content_key CHAR(64) CHARACTER SET ascii NOT NULL,
 draft_json MEDIUMTEXT NOT NULL,
 published_json MEDIUMTEXT NULL,
 version INT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL,
 published_at DATETIME NULL,
 PRIMARY KEY(content_kind,content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS denors_content_revisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 content_kind VARCHAR(24) CHARACTER SET ascii NOT NULL,
 content_key CHAR(64) CHARACTER SET ascii NOT NULL,
 action VARCHAR(24) CHARACTER SET ascii NOT NULL,
 before_json MEDIUMTEXT NOT NULL,
 after_json MEDIUMTEXT NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL,
 INDEX(content_kind,content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
