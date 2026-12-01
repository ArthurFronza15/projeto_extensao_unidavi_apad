<?php
// Endpoint público (visitantes) chamado por fetch quando a pessoa clica em "Enviar pelo WhatsApp".
// Registra a solicitação de adoção no banco; só depois o consulta.js abre o WhatsApp.
// Responde sempre em JSON.
require __DIR__ . '/auth.php';
require __DIR__ . '/solicitacoes.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function responder(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function falhar($erros, int $codigo = 422): void
{
    responder(['ok' => false, 'erros' => (array) $erros], $codigo);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    falhar('Método não permitido.', 405);
}
if (!hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
    falhar('Sessão expirada. Recarregue a página e tente novamente.', 403);
}

$animalId = filter_var($_POST['animal_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($animalId === false) {
    falhar('Animal não informado.');
}

$d = [
    'nome'       => trim((string) ($_POST['nome'] ?? '')),
    'nascimento' => trim((string) ($_POST['nascimento'] ?? '')),
    'telefone'   => preg_replace('/\D/', '', (string) ($_POST['telefone'] ?? '')),
    'endereco'   => trim((string) ($_POST['endereco'] ?? '')),
    'residencia' => (string) ($_POST['residencia'] ?? ''),
    'adultos'    => filter_var($_POST['adultos'] ?? '', FILTER_VALIDATE_INT),
    'criancas'   => filter_var($_POST['criancas'] ?? '', FILTER_VALIDATE_INT),
    'porte'      => (string) ($_POST['porte'] ?? ''),
    'outros'     => (string) ($_POST['outros'] ?? 'Não'),
    'visita'     => trim(str_replace("\r", '', (string) ($_POST['visita'] ?? ''))),
];

$erros = [];
if ($d['nome'] === '' || mb_strlen($d['nome']) > 120) {
    $erros[] = 'Informe seu nome completo (até 120 caracteres).';
}

$nasc = DateTime::createFromFormat('!Y-m-d', $d['nascimento']);
if (!$nasc || $nasc->format('Y-m-d') !== $d['nascimento'] || $nasc > new DateTime('today') || (int) $nasc->format('Y') < 1900) {
    $erros[] = 'Informe uma data de nascimento válida.';
}

if (!preg_match('/^[1-9][0-9]{9,10}$/', $d['telefone'])) {
    $erros[] = 'Informe seu telefone com DDD. Ex.: (47) 99999-9999.';
}
if ($d['endereco'] === '' || mb_strlen($d['endereco']) > 255) {
    $erros[] = 'Informe seu endereço (até 255 caracteres).';
}
if (!in_array($d['residencia'], LISTA_RESIDENCIAS, true)) {
    $erros[] = 'Escolha o tipo de residência.';
}
if ($d['adultos'] === false || $d['adultos'] < 1 || $d['adultos'] > 50) {
    $erros[] = 'Informe a quantidade de adultos na casa (mínimo 1).';
}
if ($d['criancas'] === false || $d['criancas'] < 0 || $d['criancas'] > 50) {
    $erros[] = 'Informe a quantidade de crianças na casa.';
}
if ($d['porte'] === '') {
    $d['porte'] = null; // opcional
} elseif (!in_array($d['porte'], LISTA_PORTES_DESEJADOS, true)) {
    $erros[] = 'Porte desejado inválido.';
}
if (!in_array($d['outros'], ['Sim', 'Não'], true)) {
    $erros[] = 'Informe se possui outros animais em casa.';
}
$d['outros'] = $d['outros'] === 'Sim';

if ($d['visita'] === '') {
    $d['visita'] = null;
} elseif (mb_strlen($d['visita']) > 1000) {
    $erros[] = 'A disponibilidade para visita pode ter no máximo 1000 caracteres.';
}

if ($erros) {
    falhar($erros);
}

try {
    if (!animalDisponivel($animalId)) {
        falhar('Este animal não está mais disponível para adoção.', 404);
    }
    $id = inserirSolicitacao($animalId, $d);
    responder(['ok' => true, 'id' => $id]);
} catch (PDOException $e) {
    error_log('APAD banco de dados: ' . $e->getMessage());
    falhar('Erro ao registrar a solicitação.' . (DEPURAR_ERROS ? ' Detalhe: ' . $e->getMessage() : ' Tente novamente.'), 500);
}
