<?php
require_once __DIR__ . '/customers.php';
require_once __DIR__ . '/customer_import.php';

function customer_save($values, $id = null)
{
    $fields = array_keys(customer_fields());
    if ($id === null) {
        $columns = implode(', ', $fields);
        $placeholders = array();
        foreach ($fields as $field) {
            $placeholders[] = ':' . $field;
        }
        $stmt = db()->prepare('INSERT INTO customers (' . $columns . ') VALUES (' . implode(', ', $placeholders) . ')');
        $params = array();
        foreach ($fields as $field) {
            $params[':' . $field] = $values[$field];
        }
        $stmt->execute($params);
        return (int) db()->lastInsertId();
    }
    $assignments = array();
    foreach ($fields as $field) {
        $assignments[] = $field . ' = :' . $field;
    }
    $params = array();
    foreach ($fields as $field) {
        $params[':' . $field] = $values[$field];
    }
    $params[':id'] = (int) $id;
    $stmt = db()->prepare('UPDATE customers SET ' . implode(', ', $assignments) . ', updated_at = NOW() WHERE id = :id AND deleted_at IS NULL');
    $stmt->execute($params);
    return (int) $id;
}

function customer_audit($userId, $action, $customerId, $details = array())
{
    $stmt = db()->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details_json, ip_address) VALUES (:user_id, :action, \'customer\', :entity_id, :details, :ip)');
    $stmt->execute(array(
        ':user_id' => (int) $userId,
        ':action' => $action,
        ':entity_id' => (string) $customerId,
        ':details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
    ));
}

function customer_table_rows($search, $page, $perPage)
{
    $pdo = db();
    $where = 'deleted_at IS NULL';
    $queryWhere = 'c.deleted_at IS NULL';
    $params = array();
    if ($search !== '') {
        $where .= ' AND (id_pelanggan LIKE :count_id OR nama LIKE :count_name OR nomor_meter LIKE :count_meter)';
        $queryWhere .= ' AND (c.id_pelanggan LIKE :query_id OR c.nama LIKE :query_name OR c.nomor_meter LIKE :query_meter)';
        $pattern = '%' . $search . '%';
        $params[':count_id'] = $pattern;
        $params[':count_name'] = $pattern;
        $params[':count_meter'] = $pattern;
        $params[':query_id'] = $pattern;
        $params[':query_name'] = $pattern;
        $params[':query_meter'] = $pattern;
    }
    $countParams = array();
    foreach ($params as $key => $value) {
        if (strpos($key, ':count_') === 0) {
            $countParams[$key] = $value;
        }
    }
    $queryParams = array();
    foreach ($params as $key => $value) {
        if (strpos($key, ':query_') === 0) {
            $queryParams[$key] = $value;
        }
    }
    $count = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE ' . $where);
    $count->execute($countParams);
    $total = (int) $count->fetchColumn();
    $maxPage = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, (int) $page), $maxPage);
    $offset = ($page - 1) * $perPage;
    $query = $pdo->prepare('SELECT c.*, (SELECT COUNT(*) FROM customers d WHERE d.id_pelanggan = c.id_pelanggan AND d.deleted_at IS NULL) AS idpel_versions FROM customers c WHERE ' . $queryWhere . ' ORDER BY c.created_at DESC, c.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset);
    $query->execute($queryParams);
    return array('rows' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage);
}
