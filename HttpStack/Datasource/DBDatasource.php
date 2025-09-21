<?php 
namespace HttpStack\Datasource;
use HttpStack\Abstract\AbstractDatasource;
use HttpStack\DataBase\DBConnect;
use PDO;

class DBDatasource extends AbstractDatasource {
    protected DBConnect $dbConnect;
    protected string $tableName;
    protected string $primaryKey;
    protected int|string|null $rowID; // Can be int or string (e.g., UUIDs), null if no active row

    public function __construct(
        DBConnect $dbConnect,
        string $tableName,
        string $primaryKey = 'id', // Allow primary key to be configured
        bool $readOnly = true
    ) {
        parent::__construct($readOnly);
        $this->dbConnect = $dbConnect;
        $this->tableName = $tableName;
        $this->primaryKey = $primaryKey;
        $this->rowID = null; // Initialize rowID to null
    }
    public function setRowID(int|string $rowID): void {
        $this->rowID = $rowID;
    }

    public function getRowID(): int|string|null {
        return $this->rowID;
    }

    public function clearRowID(): void {
        $this->rowID = null;
    }

    public function fetch(string|array|null $key): array {
        if (is_null($key)) {
            // If rowID is set, fetch the active row
            if ($this->rowID !== null) {
                $stmt = $this->dbConnect->prepare("SELECT * FROM {$this->tableName} WHERE {$this->primaryKey} = ?");
                $stmt->execute([$this->rowID]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return $row ? [$row] : []; // Return as an array containing the single row, or empty array
            }
            // Otherwise, fetch all rows
            $stmt = $this->dbConnect->query("SELECT * FROM {$this->tableName}");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif (is_array($key)) {
            // Handle multiple keys (assuming $key is an array of primary key values)
            if (empty($key)) {
                return [];
            }
            $placeholders = implode(',', array_fill(0, count($key), '?'));
            $stmt = $this->dbConnect->prepare("SELECT * FROM {$this->tableName} WHERE {$this->primaryKey} IN ({$placeholders})");
            $stmt->execute($key);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Handle single key (string)
            $stmt = $this->dbConnect->prepare("SELECT * FROM {$this->tableName} WHERE {$this->primaryKey} = ?");
            $stmt->execute([$key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $this->setRowID($row[$this->primaryKey]); // Set active rowID
                return [$row]; // Return as an array containing the single row
            }
            return []; // Not found
        }
    }

    public function save(array $data): void {
        if ($this->readOnly || empty($data)) {
            return;
        }

        $pkValue = $data[$this->primaryKey] ?? null;

        if ($pkValue !== null) {
            // UPDATE: Primary key is present in $data
            $updateFields = $data;
            unset($updateFields[$this->primaryKey]);

            if (empty($updateFields)) {
                return;
            }

            $setClauses = [];
            foreach (array_keys($updateFields) as $field) {
                $setClauses[] = "`{$field}` = ?";
            }
            $sql = "UPDATE `{$this->tableName}` SET " . implode(', ', $setClauses) . " WHERE `{$this->primaryKey}` = ?";
            
            $params = array_values($updateFields);
            $params[] = $pkValue;

            $stmt = $this->dbConnect->prepare($sql);
            $stmt->execute($params);
            $this->setRowID($pkValue);

        } else {
            // INSERT: Primary key is not present in $data
            $fields = array_map(fn($field) => "`{$field}`", array_keys($data));
            $placeholders = implode(',', array_fill(0, count($data), '?'));
            $sql = "INSERT INTO `{$this->tableName}` (" . implode(',', $fields) . ") VALUES ({$placeholders})";
            
            $stmt = $this->dbConnect->prepare($sql);
            $stmt->execute(array_values($data));

            if (isset($data[$this->primaryKey])) {
                $this->setRowID($data[$this->primaryKey]);
            } else {
                $lastId = $this->dbConnect->lastInsertId();
                if ($lastId && $lastId !== "0") { 
                    $this->setRowID($lastId);
                }
            }
        }
    }

    public function delete(mixed $key): void {
        // Implementation from previous correct answer
    }
}