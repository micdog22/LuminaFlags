<?php
class FlagRepo {
    public static function listByEnv(string $env): array {
        $db = DB::conn();
        $stmt = $db->prepare("
          SELECT f.id, f.flag_key, f.name, f.type, f.description, f.tags,
                 fe.enabled, fe.value
          FROM flags f
          LEFT JOIN flag_env fe ON fe.flag_id=f.id AND fe.env_key=:env
          ORDER BY f.flag_key ASC
        ");
        $stmt->bindValue(':env', $env, SQLITE3_TEXT);
        $res = $stmt->execute();

        $out = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $out[] = self::hydrate($row, $env);
        }
        return $out;
    }

    public static function getOne(string $key, string $env): ?array {
        $db = DB::conn();
        $stmt = $db->prepare("
          SELECT f.id, f.flag_key, f.name, f.type, f.description, f.tags,
                 fe.enabled, fe.value
          FROM flags f
          LEFT JOIN flag_env fe ON fe.flag_id=f.id AND fe.env_key=:env
          WHERE f.flag_key=:k
          LIMIT 1
        ");
        $stmt->bindValue(':env', $env, SQLITE3_TEXT);
        $stmt->bindValue(':k', $key, SQLITE3_TEXT);
        $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
        return $row ? self::hydrate($row, $env) : null;
    }

    public static function create(array $data): int {
        self::validateBase($data);

        $db = DB::conn();
        $db->exec('BEGIN');
        try {
            $stmt = $db->prepare("INSERT INTO flags(flag_key,name,type,description,tags)
                                  VALUES(:k,:n,:t,:d,:g)");
            $stmt->bindValue(':k', $data['flag_key'], SQLITE3_TEXT);
            $stmt->bindValue(':n', $data['name'], SQLITE3_TEXT);
            $stmt->bindValue(':t', $data['type'], SQLITE3_TEXT);
            $stmt->bindValue(':d', $data['description'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':g', $data['tags'] ?? '', SQLITE3_TEXT);
            $stmt->execute();

            $id = (int)DB::conn()->lastInsertRowID();

            // valor/enable por env informado (default se não vier)
            $env = $data['env'] ?? 'default';
            $stmt2 = $db->prepare("INSERT INTO flag_env(flag_id, env_key, enabled, value)
                                   VALUES(:id,:env,:en,:val)");
            $stmt2->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt2->bindValue(':env', $env, SQLITE3_TEXT);
            $stmt2->bindValue(':en', !empty($data['enabled']) ? 1 : 0, SQLITE3_INTEGER);
            $stmt2->bindValue(':val', self::normalizeValue($data['type'], $data['value'] ?? ''), SQLITE3_TEXT);
            $stmt2->execute();

            $db->exec('COMMIT');
            return $id;
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function update(int $id, array $data): void {
        self::validateBase($data, updating:true);

        $db = DB::conn();
        $db->exec('BEGIN');
        try {
            $stmt = $db->prepare("UPDATE flags SET name=:n, type=:t, description=:d, tags=:g
                                  WHERE id=:id");
            $stmt->bindValue(':n', $data['name'], SQLITE3_TEXT);
            $stmt->bindValue(':t', $data['type'], SQLITE3_TEXT);
            $stmt->bindValue(':d', $data['description'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':g', $data['tags'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();

            $env = $data['env'] ?? 'default';
            $stmt2 = $db->prepare("
              INSERT INTO flag_env(flag_id, env_key, enabled, value)
              VALUES(:id,:env,:en,:val)
              ON CONFLICT(flag_id,env_key) DO UPDATE SET
                enabled=excluded.enabled,
                value=excluded.value
            ");
            $stmt2->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt2->bindValue(':env', $env, SQLITE3_TEXT);
            $stmt2->bindValue(':en', !empty($data['enabled']) ? 1 : 0, SQLITE3_INTEGER);
            $stmt2->bindValue(':val', self::normalizeValue($data['type'], $data['value'] ?? ''), SQLITE3_TEXT);
            $stmt2->execute();

            $db->exec('COMMIT');
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function delete(int $id): void {
        $db = DB::conn();
        $stmt = $db->prepare("DELETE FROM flags WHERE id=:id");
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $stmt->execute();
    }

    private static function hydrate(array $row, string $env): array {
        $enabled = (int)($row['enabled'] ?? 0) === 1;
        $val = $row['value'] ?? '';
        $parsed = self::parseValue($row['type'], $val);
        return [
            'id'          => (int)$row['id'],
            'flag_key'    => $row['flag_key'],
            'name'        => $row['name'],
            'type'        => $row['type'],
            'description' => $row['description'],
            'tags'        => $row['tags'],
            'env'         => $env,
            'enabled'     => $enabled,
            'valueRaw'    => $val,
            'value'       => $enabled ? $parsed : self::defaultForType($row['type']),
        ];
    }

    private static function validateBase(array $d, bool $updating=false): void {
        $allowed = ['boolean','number','string','json'];
        if (!$updating) {
            if (empty($d['flag_key']) || !preg_match('/^[a-z0-9\._-]{3,50}$/', $d['flag_key'])) {
                throw new InvalidArgumentException('flag_key inválida (use a-z,0-9,.,_,-, 3-50 chars)');
            }
        }
        if (empty($d['name']))  throw new InvalidArgumentException('name é obrigatório');
        if (empty($d['type']) || !in_array($d['type'], $allowed, true)) {
            throw new InvalidArgumentException('type inválido');
        }
        // valida coerência do value
        self::normalizeValue($d['type'], $d['value'] ?? '');
    }

    private static function normalizeValue(string $type, string $v): string {
        switch ($type) {
            case 'boolean':
                $v = strtolower(trim($v));
                if (!in_array($v, ['true','false','1','0',''], true)) {
                    throw new InvalidArgumentException('boolean aceita true/false/1/0');
                }
                return ($v === '1' || $v === 'true') ? 'true' : 'false';
            case 'number':
                if ($v === '' || !is_numeric($v)) {
                    throw new InvalidArgumentException('number requer valor numérico');
                }
                return (string)(0 + $v);
            case 'string':
                return (string)$v;
            case 'json':
                if ($v === '') return '{}';
                json_decode($v);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new InvalidArgumentException('json inválido');
                }
                return $v;
        }
        return $v;
    }

    private static function parseValue(string $type, string $v) {
        return match ($type) {
            'boolean' => ($v === 'true'),
            'number'  => 0 + $v,
            'string'  => $v,
            'json'    => $v !== '' ? json_decode($v, true) : (object)[],
            default   => null
        };
    }

    private static function defaultForType(string $type) {
        return match ($type) {
            'boolean' => false,
            'number'  => 0,
            'string'  => '',
            'json'    => (object)[],
            default   => null
        };
    }
}
