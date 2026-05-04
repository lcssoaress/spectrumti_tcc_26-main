<?php
ob_start();
session_start();

// SIMULA LOGIN (REMOVER EM PRODUÇÃO)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['nivel'] = 0;
}

ob_clean();
header('Content-Type: application/json; charset=utf-8');

// Configurações de Conexão
$host = "localhost";
$user = "root";
$password = "";
$database = "spectrum";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); 

try {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Sessão inválida']);
        exit;
    }

    $conn = new mysqli($host, $user, $password, $database);
    $conn->set_charset("utf8mb4");

    $action = $_GET['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    // FUNÇÃO AUXILIAR: AULAS + DURAÇÃO (Apenas Cursos Ativos)
    function adicionarInfoCursos($lista, $conn) {
        foreach ($lista as &$item) {
            $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_aulas,
                    COALESCE(SUM(duracao),0) as total_duracao
                FROM cursos
                WHERE id_trilha = ?
                AND status = 1
            ");
            $stmt->bind_param("i", $item['id_trilha']);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();

            $item['total_aulas'] = $res['total_aulas'];
            $item['total_duracao'] = $res['total_duracao'];
        }
        return $lista;
    }

    // FUNÇÃO AUXILIAR: MARCAR FAVORITOS
    function marcarFavoritos($lista, $conn, $user_id) {
        foreach ($lista as &$item) {
            $stmt = $conn->prepare("
                SELECT 1 
                FROM meusinteresses 
                WHERE id_user = ? AND id_trilha = ?
                LIMIT 1
            ");
            $stmt->bind_param("ii", $user_id, $item['id_trilha']);
            $stmt->execute();
            $result = $stmt->get_result();
            $item['favorito'] = $result->num_rows > 0 ? 1 : 0;
        }
        return $lista;
    }

    switch ($action) {

        case 'dashboard':
            // MINHAS TRILHAS (Ativas e em progresso)
            $sql = "SELECT t.*, i.nome as nome_tag, p.status as progresso_status
                    FROM trilha t
                    JOIN progresso_trilha p ON p.id_trilha = t.id_trilha
                    LEFT JOIN tag_interesse i ON t.id_tag_interesse = i.id_interesse
                    WHERE p.id_user = ? AND p.status = 1 AND t.status = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $em_andamento = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // RECOMENDADOS (Ativos e não matriculados)
            $sql = "SELECT t.*, i.nome as nome_tag, 0 as progresso_status
                    FROM trilha t
                    LEFT JOIN tag_interesse i ON t.id_tag_interesse = i.id_interesse
                    WHERE t.id_trilha NOT IN (SELECT id_trilha FROM progresso_trilha WHERE id_user = ?)
                    AND t.status = 1 LIMIT 5";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $recomendados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // INTERESSES (Favoritados e Ativos)
            $sql = "SELECT t.*, i.nome as nome_tag, p.status as progresso_status
                    FROM trilha t
                    JOIN meusinteresses mi ON mi.id_trilha = t.id_trilha
                    LEFT JOIN tag_interesse i ON t.id_tag_interesse = i.id_interesse
                    LEFT JOIN progresso_trilha p ON p.id_trilha = t.id_trilha AND p.id_user = ?
                    WHERE mi.id_user = ? AND t.status = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $user_id, $user_id);
            $stmt->execute();
            $interesses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // Processar metadados
            $em_andamento = adicionarInfoCursos(marcarFavoritos($em_andamento, $conn, $user_id), $conn);
            $recomendados = adicionarInfoCursos(marcarFavoritos($recomendados, $conn, $user_id), $conn);
            $interesses = adicionarInfoCursos(marcarFavoritos($interesses, $conn, $user_id), $conn);

            echo json_encode([
                'success' => true,
                'em_andamento' => $em_andamento,
                'recomendados' => $recomendados,
                'interesses' => $interesses
            ]);
        break;

        case 'listar_todas': // 🔥 NOVA TELA: Apenas Ativos
            $sql = "SELECT t.*, i.nome as nome_tag, p.status as progresso_status
                    FROM trilha t
                    LEFT JOIN tag_interesse i ON t.id_tag_interesse = i.id_interesse
                    LEFT JOIN progresso_trilha p ON p.id_trilha = t.id_trilha AND p.id_user = ?
                    WHERE t.status = 1 
                    ORDER BY t.nome ASC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $todas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $todas = adicionarInfoCursos(marcarFavoritos($todas, $conn, $user_id), $conn);
            echo json_encode($todas); // Retorna array puro conforme esperado pelo JS
        break;

        case 'listar_tags': // 🔥 Popula o select de filtro
            $result = $conn->query("SELECT id_interesse, nome FROM tag_interesse ORDER BY nome ASC");
            echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        break;

        case 'toggle_favorito':
            $id_trilha = $_POST['id_trilha'] ?? 0;
            $stmt = $conn->prepare("SELECT 1 FROM meusinteresses WHERE id_user = ? AND id_trilha = ? LIMIT 1");
            $stmt->bind_param("ii", $user_id, $id_trilha);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("DELETE FROM meusinteresses WHERE id_user = ? AND id_trilha = ?");
                $stmt->bind_param("ii", $user_id, $id_trilha);
                $stmt->execute();
                echo json_encode(['success' => true, 'favorito' => 0]);
            } else {
                $stmt = $conn->prepare("INSERT INTO meusinteresses (id_user, id_trilha) VALUES (?, ?)");
                $stmt->bind_param("ii", $user_id, $id_trilha);
                $stmt->execute();
                echo json_encode(['success' => true, 'favorito' => 1]);
            }
        break;

        case 'list': // Administrativo (apenas ativos para simplicidade)
            $sql = "SELECT t.*, i.nome as nome_tag FROM trilha t 
                    LEFT JOIN tag_interesse i ON t.id_tag_interesse = i.id_interesse 
                    WHERE t.status = 1";
            $result = $conn->query($sql);
            echo json_encode(['success' => true, 'dados' => $result->fetch_all(MYSQLI_ASSOC)]);
        break;
    }

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

ob_end_flush();