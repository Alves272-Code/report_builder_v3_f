<?php
// api.php - Restful Endpoint handling fully secure asynchronous layout execution
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $user = rb_require_auth();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    if ($action === 'get_fields') {
        rb_json(['success' => true, 'fields' => $translation]);
    }

    if ($action === 'preview_chart' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $datasetConfig = $input['dataset'] ?? [];
        $chartConfig = $input['chart'] ?? [];

        $aggregate = $queryBuilder->getAggregate($datasetConfig, $chartConfig);
        $renderer = new ChartRenderer();
        $chartPayload = $renderer->render($aggregate, $chartConfig);

        rb_json(['success' => true, 'chart' => $chartPayload]);
    }

    if ($action === 'chart') {
        if ($method === 'GET') {
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($id > 0) {
                $res = $dbClass->query("SELECT * FROM rb_charts WHERE id = ? AND created_by = ?", [$id, $user]);
                if (empty($res)) rb_json(['success' => false, 'message' => 'Gráfico não encontrado'], 404);
                $res[0]['config'] = json_decode($res[0]['config'], true);
                rb_json(['success' => true, 'chart' => $res[0]]);
            } else {
                $res = $dbClass->query("SELECT * FROM rb_charts WHERE status = 1 AND created_by = ? ORDER BY id DESC", [$user]);
                foreach ($res as &$row) { $row['config'] = json_decode($row['config'], true); }
                rb_json(['success' => true, 'charts' => $res]);
            }
        }

        if ($method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $id = isset($input['id']) ? (int)$input['id'] : 0;
            $title = trim($input['title'] ?? '');
            $type = trim($input['type'] ?? 'bar');
            $config = isset($input['config']) ? json_encode($input['config']) : '{}';

            if ($title === '') rb_json(['success' => false, 'message' => 'Título obrigatório'], 400);

            if ($id > 0) {
                $dbClass->execute("UPDATE rb_charts SET title = ?, type = ?, config = ?, updated_at = NOW() WHERE id = ? AND created_by = ?", [$title, $type, $config, $id, $user]);
                rb_json(['success' => true, 'message' => 'Gráfico atualizado', 'id' => $id]);
            } else {
                $newId = $dbClass->execute("INSERT INTO rb_charts (title, type, config, created_by, created_at, updated_at, status) VALUES (?, ?, ?, ?, NOW(), NOW(), 1)", [$title, $type, $config, $user]);
                rb_json(['success' => true, 'message' => 'Gráfico criado', 'id' => $newId]);
            }
        }

        if ($method === 'DELETE') {
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($id <= 0) rb_json(['success' => false, 'message' => 'ID inválido'], 400);
            $dbClass->execute("UPDATE rb_charts SET status = 0, deleted_at = NOW() WHERE id = ? AND created_by = ?", [$id, $user]);
            rb_json(['success' => true, 'message' => 'Gráfico removido']);
        }
    }

    if ($action === 'dashboard') {
        if ($method === 'GET') {
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($id > 0) {
                $res = $dbClass->query("SELECT * FROM rb_dashboards WHERE id = ? AND created_by = ?", [$id, $user]);
                if (empty($res)) rb_json(['success' => false, 'message' => 'Dashboard não encontrado'], 404);
                $res[0]['config'] = json_decode($res[0]['config'], true);
                rb_json(['success' => true, 'dashboard' => $res[0]]);
            } else {
                $res = $dbClass->query("SELECT * FROM rb_dashboards WHERE status = 1 AND created_by = ? ORDER BY id DESC", [$user]);
                foreach ($res as &$row) { $row['config'] = json_decode($row['config'], true); }
                rb_json(['success' => true, 'dashboards' => $res]);
            }
        }

        if ($method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $id = isset($input['id']) ? (int)$input['id'] : 0;
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            $config = isset($input['config']) ? json_encode($input['config']) : '{}';
            $isPublic = isset($input['is_public']) ? (int)$input['is_public'] : 0;

            if ($name === '') rb_json(['success' => false, 'message' => 'Nome obrigatório'], 400);

            if ($id > 0) {
                $dbClass->execute("UPDATE rb_dashboards SET name = ?, description = ?, config = ?, is_public = ?, updated_at = NOW() WHERE id = ? AND created_by = ?", [$name, $description, $config, $isPublic, $id, $user]);
                rb_json(['success' => true, 'message' => 'Dashboard atualizado', 'id' => $id]);
            } else {
                $newId = $dbClass->execute("INSERT INTO rb_dashboards (name, description, config, is_public, created_by, created_at, updated_at, status) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 1)", [$name, $description, $config, $isPublic, $user]);
                rb_json(['success' => true, 'message' => 'Dashboard criado', 'id' => $newId]);
            }
        }

        if ($method === 'DELETE') {
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($id <= 0) rb_json(['success' => false, 'message' => 'ID inválido'], 400);
            $dbClass->execute("UPDATE rb_dashboards SET status = 0, deleted_at = NOW() WHERE id = ? AND created_by = ?", [$id, $user]);
            rb_json(['success' => true, 'message' => 'Dashboard removido']);
        }
    }
} catch (Exception $e) {
    rb_log("API Global Exception: " . $e->getMessage());
    rb_json(['success' => false, 'message' => 'Ocorreu um erro no servidor crítico.'], 500);
}
?>