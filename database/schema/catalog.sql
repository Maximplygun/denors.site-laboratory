CREATE TABLE IF NOT EXISTS denors_products (
 source_id BIGINT UNSIGNED PRIMARY KEY, sku VARCHAR(255) NOT NULL, name TEXT NOT NULL,
 h1 TEXT NOT NULL, seo_title TEXT NOT NULL, seo_description TEXT NULL,
 description_text MEDIUMTEXT NOT NULL, source_description_html MEDIUMTEXT NOT NULL,
 original_url TEXT NOT NULL, original_path TEXT NOT NULL, path_hash CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
 stock_status VARCHAR(32) NOT NULL, price_kopecks BIGINT UNSIGNED NULL,
 source_payload MEDIUMTEXT NOT NULL, import_hash CHAR(64) CHARACTER SET ascii NOT NULL,
 INDEX denors_product_sku (sku(128)), INDEX denors_product_name (name(128))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS denors_categories (
 category_key CHAR(64) CHARACTER SET ascii PRIMARY KEY, name VARCHAR(255) NOT NULL,
 parent_key CHAR(64) CHARACTER SET ascii NULL, chain_json TEXT NOT NULL,
 original_path TEXT NULL, description_text MEDIUMTEXT NULL,
 FOREIGN KEY (parent_key) REFERENCES denors_categories(category_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS denors_product_categories (
 source_id BIGINT UNSIGNED NOT NULL, category_key CHAR(64) CHARACTER SET ascii NOT NULL,
 PRIMARY KEY(source_id,category_key),
 FOREIGN KEY(source_id) REFERENCES denors_products(source_id),
 FOREIGN KEY(category_key) REFERENCES denors_categories(category_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS denors_images (
 image_key CHAR(64) CHARACTER SET ascii PRIMARY KEY, source_url TEXT NOT NULL,
 local_path TEXT NULL, checksum CHAR(64) CHARACTER SET ascii NULL, mime VARCHAR(64) NULL,
 download_status VARCHAR(32) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS denors_product_images (
 source_id BIGINT UNSIGNED NOT NULL, image_key CHAR(64) CHARACTER SET ascii NOT NULL,
 role VARCHAR(32) NOT NULL, position INT UNSIGNED NOT NULL,
 PRIMARY KEY(source_id,image_key,role),
 FOREIGN KEY(source_id) REFERENCES denors_products(source_id),
 FOREIGN KEY(image_key) REFERENCES denors_images(image_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
