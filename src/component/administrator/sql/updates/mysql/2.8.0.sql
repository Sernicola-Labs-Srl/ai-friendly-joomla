ALTER TABLE `#__aifriendly_content_state`
  ADD COLUMN `override_md` mediumtext NULL,
  ADD COLUMN `override_mode` varchar(10) NOT NULL DEFAULT 'replace',
  ADD COLUMN `override_modified` datetime NULL DEFAULT NULL;
