-- Tabela para múltiplas imagens por notícia (post)
CREATE TABLE IF NOT EXISTS post_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  media_id   INT UNSIGNED NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_post_images_post (post_id),
  KEY idx_post_images_primary (post_id, is_primary),
  CONSTRAINT fk_post_images_post
    FOREIGN KEY (post_id) REFERENCES posts (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_post_images_media
    FOREIGN KEY (media_id) REFERENCES media (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
