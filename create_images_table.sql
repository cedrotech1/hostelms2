CREATE TABLE IF NOT EXISTS `images` (
  `regnumber` varchar(50) NOT NULL,
  `image` longblob,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`regnumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
