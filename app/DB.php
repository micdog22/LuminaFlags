<?php
class DB {
    private static ?SQLite3 $db = null;

    public static function init(string $path): void {
        self::$db = new SQLite3($path);
        self::$db->enableExceptions(true);
        self::$db->exec('PRAGMA foreign_keys = ON;');
    }

    public static function conn(): SQLite3 {
        return self::$db;
    }

    public static function migrate(): void {
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS environments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  env_key TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS flags (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  flag_key TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  type TEXT NOT NULL CHECK(type IN ('boolean','number','string','json')),
  description TEXT DEFAULT '',
  tags TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS flag_env (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  flag_id INTEGER NOT NULL,
  env_key TEXT NOT NULL,
  enabled INTEGER NOT NULL DEFAULT 1,
  value TEXT NOT NULL DEFAULT '',
  CONSTRAINT fk_flag FOREIGN KEY(flag_id) REFERENCES flags(id) ON DELETE CASCADE,
  UNIQUE(flag_id, env_key)
);

-- ambiente default
INSERT OR IGNORE INTO environments (env_key, name) VALUES ('default','Default');
SQL;
        self::$db->exec($sql);
    }
}
