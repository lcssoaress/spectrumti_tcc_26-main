<?php
session_start();
header('Content-Type: application/json');

$host = "localhost";
$user = "gabrielkafferDS";
$password = "gabrielkafferDS123@";
$database = "spectrum";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    echo json_encode(["error" => "Erro conexão"]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Não logado"]);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';

// --- AÇÕES PARA A TELA DE "TODAS AS TRILHAS" (PÚBLICO/ALUNO) ---

// Lista todas as trilhas com detalhes de progresso e tags
if ($action == "listar_todas") {
    $sql = "SELECT 
                t.id_trilha, 
                t.nome, 
                t.descricao, 
                ti.nome AS nome_tag,
                pt.status AS progresso_status,
                (SELECT COUNT(*) FROM cursos WHERE id_trilha = t.id_trilha) AS total_aulas,
                (SELECT SUM(duracao) FROM cursos WHERE id_trilha = t.id_trilha) AS total_duracao,
                IF(mi.id_meu_interesse IS NOT NULL, 1, 0) AS favorito
            FROM trilha t
            LEFT JOIN tag_interesse ti ON t.id_tag_interesse = ti.id_interesse
            LEFT JOIN progresso_trilha pt ON t.id_trilha = pt.id_trilha AND pt.id_user = ?
            LEFT JOIN meusInteresses mi ON t.id_trilha = mi.id_trilha AND mi.id_user = ?
            WHERE t.status = 1 
            ORDER BY t.nome ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode($data);
    exit;
}

// Lista apenas as tags para preencher o SELECT de filtros
if ($action == "listar_tags") {
    $result = $conn->query("SELECT id_interesse, nome FROM tag_interesse ORDER BY nome ASC");
    $tags = [];
    while ($row = $result->fetch_assoc()) {
        $tags[] = $row;
    }
    echo json_encode($tags);
    exit;
}

// --- AÇÕES ADMINISTRATIVAS (EXIGEM NÍVEL 0) ---

// Verifica nível para as ações abaixo
$stmt_nv = $conn->prepare("SELECT nivel FROM usuarios WHERE id = ?");
$stmt_nv->bind_param("i", $userId);
$stmt_nv->execute();
$res_nv = $stmt_nv->get_result()->fetch_assoc();

if ($res_nv['nivel'] != 0) {
    echo json_encode(["error" => "Sem permissão"]);
    exit;
}

// LISTAR TAGS (CRUD ADM)
if ($action == "list") {
    $result = $conn->query("SELECT * FROM tag_interesse ORDER BY id_interesse DESC");
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode($data);
}

// CRIAR TAG
if ($action == "create") {
    $nome = $_POST['nome'] ?? '';
    $img = $_POST['img'] ?? '';

    if (!$nome) {
        echo json_encode(["error" => "Nome obrigatório"]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO tag_interesse (nome, img) VALUES (?, ?)");
    $stmt->bind_param("ss", $nome, $img);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

// EDITAR TAG
if ($action == "update") {
    $id = $_POST['id'];
    $nome = $_POST['nome'];
    $img = $_POST['img'];

    $stmt = $conn->prepare("UPDATE tag_interesse SET nome=?, img=? WHERE id_interesse=?");
    $stmt->bind_param("ssi", $nome, $img, $id);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

// DELETAR TAG
if ($action == "delete") {
    $id = $_POST['id'];

    $stmt = $conn->prepare("DELETE FROM tag_interesse WHERE id_interesse=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode(["success" => true]);
}
?>