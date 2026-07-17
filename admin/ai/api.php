<?php
header('Content-Type: application/json');
require_once 'config.php';

$school_id = "SCH880346871";
// Load rules from JSON file
$rulesFile = 'data_rules.json';
$rules = file_exists($rulesFile) ? json_decode(str_ireplace('$school_id',$school_id,file_get_contents($rulesFile)), true) : [];

// Assuming $db is defined in config.php as the SQLite3 connection

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'getTables':
            echo json_encode(getTables($db,$rules));
            break;
            
        case 'getColumns':
            $table = $_GET['table'] ?? '';
            if (empty($table)) {
                throw new Exception('Table name is required');
            }
            echo json_encode(getColumns($db, $table, $rules));
            break;
            
        case 'getData':
            $table = $_GET['table'] ?? '';
            $columnsParam = $_GET['columns'] ?? '';
            if (empty($table)) {
                throw new Exception('Table name is required');
            }
            if (empty($columnsParam)) {
                throw new Exception('Columns are required');
            }
            echo json_encode(getData($db, $table, $columnsParam, $rules));
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Get all tables in the database
 */
function getTables($db,$rules) {
    $tables = [];
    $query = "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name";
    $result = $db->query($query);
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $tables[] = $row['name'];
    }
    
        if (isset($rules['blocked']["tables"])) {
        $blockedTables = $rules['blocked']["tables"];
  $real = [];
        foreach($tables as $table){
        if(!in_array($table,$blockedTables)){
          $real[] = str_ireplace("_"," ",$table);
        }
        }
   return $real;
    }

     //  return $tables;
}

/**
 * Get all columns for a specific table (excluding blocked columns)
 */
function getColumns($db, $table, $rules) {
    $table = sanitizeIdentifier($table);
    
    $columns = [];
    $query = "PRAGMA table_info($table)";
    $result = $db->query($query);
    
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $columns[] = $row['name'];
    }
    $unis = $rules["blocked_columns"]['uni'];
foreach($unis as $uni){
  $rules["blocked_columns"][$table][] = $uni;
}
    // Apply blocked columns rule
    if (isset($rules['blocked_columns'][$table])) {
        $blockedColumns = $rules['blocked_columns'][$table];
        $columns = array_diff($columns, $blockedColumns);
    }
    
    return [
        'columns' => array_values($columns)
    ];
}

/**
 * Get data from a table with specific columns
 */
function getData($db, $table, $columnsParam, $rules) {
    $table = sanitizeIdentifier($table);
    
    // Parse and sanitize column names
    $requestedColumns = array_map('trim', explode(',', $columnsParam));
    $allColumns = getColumns($db, $table, $rules)['columns'];
    
    // Verify all requested columns exist and aren't blocked
    $validColumns = [];
    foreach ($requestedColumns as $col) {
        $col = sanitizeIdentifier($col);
        if (in_array($col, $allColumns)) {
            $validColumns[] = $col;
        }
    }
    
    if (empty($validColumns)) {
        throw new Exception('No valid columns selected');
    }
    
    // Check if table has foreign key relationships
    $foreignTables = [];
    if (isset($rules['foreign_keys'][$table])) {
        $foreignTables = $rules['foreign_keys'][$table];
    }
    
    // Build query
    $columnsList = array_map(function($col) use ($table) {
        return "$table.$col";
    }, $validColumns);
    
    // Add foreign key columns
    $joins = [];
    foreach ($foreignTables as $foreignDef) {
        $foreignTable = $foreignDef['table'];
        $foreignKey = $foreignDef['foreign_key'];
        $localKey = $foreignDef['local_key'];
        $selectColumns = $foreignDef['select_columns'] ?? ['*'];
        
        foreach ($selectColumns as $col) {
            $columnsList[] = "$foreignTable.$col AS {$foreignTable}_$col";
        }
        
        $joins[] = "LEFT JOIN $foreignTable ON $table.$localKey = $foreignTable.$foreignKey";
    }
    
    $columnsListStr = implode(', ', $columnsList);
    $joinsStr = implode(' ', $joins);
    
    $query = "SELECT $columnsListStr FROM $table $joinsStr";
    
    // Apply WHERE conditions if specified
    if (isset($rules['where_conditions'][$table])) {
        $conditions = [];
        foreach ($rules['where_conditions'][$table] as $condition) {
            $col = sanitizeIdentifier($condition['column']);
            $operator = $condition['operator'];
            $value = $condition['value'];
          // echo ($value);
            if ($operator === 'IS NOT NULL') {
                $conditions[] = "$table.$col IS NOT NULL";
            } else {
                $conditions[] = "$table.$col $operator '$value'";
            }
        }
        
        if (!empty($conditions)) {
            $query .= " WHERE " . implode(' AND ', $conditions);
        }
    }
    
    // Execute query
    $result = $db->query($query);
    
    $data = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        // Apply data length limit
        $maxLength = $rules['max_data_length'] ?? 1000;
        foreach ($row as $key => $value) {
            if (is_string($value) && strlen($value) > $maxLength) {
                $row[$key] = substr($value, 0, $maxLength) . '...';
            }
        }
        
        $data[] = $row;
    }
    
    // Get all column names from the result
    $resultColumns = [];
    if (!empty($data)) {
        $resultColumns = array_keys($data[0]);
    }
    
    return [
        'columns' => $resultColumns,
        'data' => $data
    ];
}

/**
 * Sanitize table/column names to prevent SQL injection
 */
function sanitizeIdentifier($identifier) {
    $identifier = preg_replace('/[^a-zA-Z0-9_]/', '', $identifier);
    
    if (empty($identifier)) {
        throw new Exception('Invalid identifier');
    }
    
    return $identifier;
}

?>