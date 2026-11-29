CREATE TABLE IF NOT EXISTS denors_category_content (
 category_key CHAR(64) CHARACTER SET ascii PRIMARY KEY,
 source_term_id BIGINT UNSIGNED NOT NULL UNIQUE, slug VARCHAR(255) NOT NULL,
 seo_title TEXT NULL, seo_description TEXT NULL, image_url TEXT NULL,
 image_path TEXT NULL, image_sha256 CHAR(64) CHARACTER SET ascii NULL,
 source_payload MEDIUMTEXT NOT NULL, import_hash CHAR(64) CHARACTER SET ascii NOT NULL,
 FOREIGN KEY (category_key) REFERENCES denors_categories(category_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
