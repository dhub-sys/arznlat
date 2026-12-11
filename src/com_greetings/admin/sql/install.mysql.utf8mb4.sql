CREATE TABLE IF NOT EXISTS `#__greetings_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL DEFAULT '',
  `company` varchar(190) NOT NULL DEFAULT '',
  `email` varchar(190) NOT NULL,
  `salutation` varchar(190) NOT NULL DEFAULT '',
  `nameday` varchar(20) NOT NULL DEFAULT '',
  `lang` varchar(5) NOT NULL DEFAULT 'el',
  `group_names` varchar(1000) NOT NULL DEFAULT '',
  `notes` text NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `unsubscribed_at` datetime NULL,
  `created` datetime NOT NULL,
  `modified` datetime NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_email` (`email`),
  KEY `idx_status` (`status`),
  KEY `idx_nameday` (`nameday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__greetings_campaigns` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `subject_en` varchar(255) NOT NULL DEFAULT '',
  `body_en` mediumtext NULL,
  `card_image` varchar(500) NOT NULL DEFAULT '',
  `audience` text NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `recipients` int unsigned NOT NULL DEFAULT 0,
  `send_at` datetime NULL,
  `created` datetime NOT NULL,
  `modified` datetime NULL,
  `queued` datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_send` (`status`,`send_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__greetings_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contact_id` int unsigned NOT NULL DEFAULT 0,
  `campaign_id` int unsigned NULL,
  `kind` varchar(20) NOT NULL,
  `ref` varchar(190) NULL,
  `to_email` varchar(190) NOT NULL,
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `unsub_url` varchar(500) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `last_error` text NULL,
  `manual` tinyint NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `scheduled` datetime NOT NULL,
  `claimed` datetime NULL,
  `sent` datetime NULL,
  `provider_id` varchar(190) NULL,
  `provider_status` varchar(20) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ref` (`ref`),
  KEY `idx_provider_id` (`provider_id`),
  KEY `idx_queue` (`status`,`scheduled`),
  KEY `idx_contact_id` (`contact_id`),
  KEY `idx_campaign_id` (`campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__greetings_settings` (
  `name` varchar(100) NOT NULL,
  `value` mediumtext NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
