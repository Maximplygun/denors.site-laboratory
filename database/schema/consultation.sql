ALTER TABLE denors_inquiries
 MODIFY actor_id BIGINT UNSIGNED NULL,
 ADD COLUMN web_context JSON NULL;
