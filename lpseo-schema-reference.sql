-- Design reference only. Replace {{prefix}} with $wpdb->prefix and {{charset_collate}} with $wpdb->get_charset_collate().
-- Install per site through versioned WordPress migrations. Do not run verbatim.

CREATE TABLE {{prefix}}lpseo_brands (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  name varchar(191) NOT NULL,
  slug varchar(120) NOT NULL,
  profile_json longtext NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_silos (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  lp_post_id bigint unsigned NOT NULL,
  brand_id bigint unsigned DEFAULT NULL,
  category varchar(16) NOT NULL,
  locale varchar(12) NOT NULL,
  market_key varchar(120) NOT NULL,
  settings_json longtext NOT NULL,
  archived_at_utc datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY lp_post (lp_post_id),
  KEY brand (brand_id),
  KEY category_market (category,locale,market_key)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_revisions (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  revision_hash char(64) NOT NULL,
  hash_version smallint unsigned NOT NULL,
  snapshot_json longtext NOT NULL,
  created_by bigint unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY silo_revision (silo_id,revision_hash)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_approvals (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  revision_id bigint unsigned NOT NULL,
  reviewer_id bigint unsigned NOT NULL,
  decision varchar(16) NOT NULL,
  note text DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY latest (revision_id,id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_topics (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  post_id bigint unsigned DEFAULT NULL,
  funnel varchar(8) NOT NULL,
  intent varchar(24) NOT NULL,
  keyword varchar(255) NOT NULL,
  title varchar(255) NOT NULL,
  status varchar(20) NOT NULL,
  editorial_json longtext NOT NULL,
  approved_content_hash char(64) DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY topic_post (post_id),
  KEY silo_status (silo_id,status,id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_keywords (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  topic_id bigint unsigned DEFAULT NULL,
  owner_key varchar(64) NOT NULL,
  dedupe_hash char(64) DEFAULT NULL,
  keyword_normalized varchar(255) NOT NULL,
  locale varchar(12) NOT NULL,
  market_key varchar(120) NOT NULL,
  intent varchar(24) NOT NULL,
  status varchar(16) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY dedupe (dedupe_hash),
  KEY owner (owner_key),
  KEY lookup (locale,market_key,intent),
  KEY topic (topic_id),
  KEY silo (silo_id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_sources (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  topic_id bigint unsigned DEFAULT NULL,
  url text NOT NULL,
  url_hash char(64) NOT NULL,
  title varchar(255) NOT NULL,
  retrieved_at_utc datetime NOT NULL,
  facts_json longtext NOT NULL,
  PRIMARY KEY  (id),
  KEY silo_url (silo_id,url_hash),
  KEY topic (topic_id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_assets (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  post_id bigint unsigned NOT NULL,
  slot_key varchar(120) NOT NULL,
  attachment_id bigint unsigned DEFAULT NULL,
  provider varchar(24) NOT NULL,
  source_url text DEFAULT NULL,
  license_json longtext NOT NULL,
  metadata_json longtext NOT NULL,
  status varchar(16) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY post_slot (post_id,slot_key),
  KEY silo (silo_id),
  KEY attachment (attachment_id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_links (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  source_topic_id bigint unsigned NOT NULL,
  target_post_id bigint unsigned DEFAULT NULL,
  link_kind varchar(16) NOT NULL,
  slot_key varchar(120) NOT NULL,
  anchor_text varchar(255) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY topic_slot (source_topic_id,slot_key),
  KEY target (target_post_id),
  KEY silo (silo_id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_jobs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  silo_id bigint unsigned NOT NULL,
  topic_id bigint unsigned DEFAULT NULL,
  revision_id bigint unsigned DEFAULT NULL,
  kind varchar(24) NOT NULL,
  stage varchar(24) NOT NULL,
  status varchar(16) NOT NULL,
  idempotency_key char(64) NOT NULL,
  attempt smallint unsigned NOT NULL,
  available_at_utc datetime NOT NULL,
  lease_token char(36) DEFAULT NULL,
  lease_until_utc datetime DEFAULT NULL,
  action_id bigint unsigned DEFAULT NULL,
  requested_by bigint unsigned DEFAULT NULL,
  input_json longtext NOT NULL,
  checkpoint_json longtext NOT NULL,
  last_error_code varchar(64) DEFAULT NULL,
  last_error_message text DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY idempotency (idempotency_key),
  KEY due (status,available_at_utc,id),
  KEY lease (status,lease_until_utc),
  KEY silo_status (silo_id,status),
  KEY topic (topic_id),
  KEY revision (revision_id)
) ENGINE=InnoDB {{charset_collate}};

CREATE TABLE {{prefix}}lpseo_schedules (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  created_at_utc datetime NOT NULL,
  updated_at_utc datetime NOT NULL,
  topic_id bigint unsigned NOT NULL,
  revision_id bigint unsigned NOT NULL,
  content_hash char(64) NOT NULL,
  version_no int unsigned NOT NULL,
  active_marker tinyint unsigned DEFAULT NULL,
  publish_at_utc datetime NOT NULL,
  timezone_name varchar(64) NOT NULL,
  status varchar(16) NOT NULL,
  created_by bigint unsigned NOT NULL,
  published_at_utc datetime DEFAULT NULL,
  last_error_code varchar(64) DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY schedule_version (topic_id,version_no),
  UNIQUE KEY active_schedule (topic_id,active_marker),
  KEY due (status,publish_at_utc,id),
  KEY revision (revision_id)
) ENGINE=InnoDB {{charset_collate}};

