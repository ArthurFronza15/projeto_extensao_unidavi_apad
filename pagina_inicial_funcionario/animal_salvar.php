<?php
// Endpoint do CRUD (chamado por fetch a partir da janela de cadastro/alteração).
// Ações: salvar (cria ou altera, conforme exista animal_id) e excluir.
// Responde sempre em JSON.
require __DIR__ . '/auth.php';
require __DIR__ . '/animais.php';

const TAMANHO_MAX_FOTO = 5 * 1024 * 1024; // 5 MB
const TIPOS_FOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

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
// Esconder o botão não basta: o servidor também barra quem não é funcionário.
if (!estaLogado()) {
    falhar('Sua sessão expirou. Entre novamente.', 401);
}
// Quando o envio passa do limite do PHP (post_max_size), $_POST e $_FILES chegam vazios.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    falhar('O arquivo enviado é maior que o limite aceito pelo servidor.', 413);
}
if (!hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
    falhar('Sessão expirada. Recarregue a página e tente novamente.', 403);
}

$acao = (string) ($_POST['acao'] ?? '');
$id = filter_var($_POST['animal_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editando = $id !== false;

try {
    // ---------------------------------------------------------------- EXCLUIR
    if ($acao === 'excluir') {
        if (!$editando) {
            falhar('Animal não informado.');
        }
        $r = excluirAnimal($id);
        if ($r === 'inexistente') {
            falhar('Animal não encontrado.', 404);
        }
        responder([
            'ok'       => true,
            'mensagem' => $r === 'inativado'
                ? 'Este animal tem solicitações de adoção registradas, então foi inativado (sai da consulta) em vez de excluído.'
                : '',
        ]);
    }

    // ----------------------------------------------------------------- SALVAR
    if ($acao !== 'salvar') {
        falhar('Ação inválida.');
    }

    $d = [
        'nome'     => trim((string) ($_POST['nome'] ?? '')),
        'especie'  => (string) ($_POST['especie'] ?? ''),
        'sexo'     => (string) ($_POST['sexo'] ?? ''),
        'faixa'    => (string) ($_POST['faixa'] ?? ''),
        'porte'    => (string) ($_POST['porte'] ?? ''),
        'castrado' => (string) ($_POST['castrado'] ?? ''),
        'resgate'  => trim((string) ($_POST['resgate'] ?? '')),
        'historia' => trim(str_replace("\r", '', (string) ($_POST['historia'] ?? ''))),
        'resp_nome' => trim((string) ($_POST['responsavel_nome'] ?? '')),
        // guarda só os dígitos (DDD + número), ex.: 47996073004
        'resp_tel'  => preg_replace('/\D/', '', (string) ($_POST['responsavel_telefone'] ?? '')),
    ];

    $erros = [];
    if ($d['nome'] === '' || mb_strlen($d['nome']) > 60) {
        $erros[] = 'Informe o nome do animal (até 60 caracteres).';
    }
    if (!in_array($d['especie'], LISTA_ESPECIES, true)) {
        $erros[] = 'Escolha a espécie.';
    }
    if (!in_array($d['sexo'], LISTA_SEXOS, true)) {
        $erros[] = 'Escolha o sexo.';
    }
    if (!in_array($d['faixa'], LISTA_FAIXAS, true)) {
        $erros[] = 'Escolha a idade.';
    }
    if (!in_array($d['porte'], LISTA_PORTES, true)) {
        $erros[] = 'Escolha o porte.';
    }
    if (!in_array($d['castrado'], ['sim', 'nao'], true)) {
        $erros[] = 'Informe se o animal é castrado.';
    }
    $d['castrado'] = $d['castrado'] === 'sim';

    // Mês do resgate (opcional): chega como "AAAA-MM" e é gravado como "AAAA-MM-01"
    if ($d['resgate'] === '') {
        $d['resgate'] = null;
    } elseif (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $d['resgate'], $m) && (int) $m[1] >= 1990 && (int) $m[1] <= (int) date('Y')) {
        $d['resgate'] = $m[1] . '-' . $m[2] . '-01';
    } else {
        $erros[] = 'Mês de resgate inválido.';
    }

    if ($d['historia'] === '') {
        $d['historia'] = null;
    } elseif (mb_strlen($d['historia']) > 3000) {
        $erros[] = 'A história pode ter no máximo 3000 caracteres.';
    }

    // Responsável: nome e telefone são obrigatórios (o telefone recebe as solicitações pelo WhatsApp)
    if ($d['resp_nome'] === '' || mb_strlen($d['resp_nome']) > 100) {
        $erros[] = 'Informe o nome do responsável (até 100 caracteres).';
    }
    if (!preg_match('/^[1-9][0-9]{9,10}$/', $d['resp_tel'])) {
        $erros[] = 'Informe o telefone do responsável com DDD. Ex.: (47) 99999-9999.';
    }

    if ($editando && !buscarAnimalPorId($id)) {
        falhar('Animal não encontrado.', 404);
    }

    // Foto (opcional): sem foto o site mostra um ícone; na alteração, se vier vazia, mantém a atual
    $f = $_FILES['foto'] ?? null;
    $temFoto = $f !== null && $f['error'] !== UPLOAD_ERR_NO_FILE;
    $ext = null;
    if (!$temFoto) {
        // nada a validar
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $erros[] = ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE)
            ? 'A foto é grande demais (máximo 5 MB).'
            : 'Não foi possível receber a foto. Tente novamente.';
    } elseif ($f['size'] > TAMANHO_MAX_FOTO) {
        $erros[] = 'A foto é grande demais (máximo 5 MB).';
    } else {
        // Confere o conteúdo real do arquivo, não a extensão que veio do navegador
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(TIPOS_FOTO[$mime]) || getimagesize($f['tmp_name']) === false) {
            $erros[] = 'A foto precisa ser JPG, PNG ou WEBP.';
        } else {
            $ext = TIPOS_FOTO[$mime];
        }
    }

    if ($erros) {
        falhar($erros);
    }

    $novaFoto = null;
    if ($temFoto) {
        if (!is_dir(PASTA_FOTOS_DISCO) && !mkdir(PASTA_FOTOS_DISCO, 0755, true)) {
            falhar('Não foi possível criar a pasta de fotos no servidor.', 500);
        }
        $novaFoto = bin2hex(random_bytes(8)) . '.' . $ext; // nome gerado pelo servidor
        if (!move_uploaded_file($f['tmp_name'], PASTA_FOTOS_DISCO . $novaFoto)) {
            falhar('Não foi possível salvar a foto no servidor.', 500);
        }
    }

    try {
        if ($editando) {
            $fotoAntiga = buscarAnimalPorId($id)['foto'];
            atualizarAnimal($id, $d, $novaFoto);
            if ($novaFoto !== null) {
                removerFotoSeSemUso($fotoAntiga);
            }
        } else {
            $id = inserirAnimal($d, $novaFoto);
        }
    } catch (PDOException $e) {
        if ($novaFoto !== null) {
            unlink(PASTA_FOTOS_DISCO . $novaFoto); // não deixa foto órfã se o banco falhar
        }
        throw $e;
    }

    responder(['ok' => true, 'animal' => linhaParaJs(buscarAnimalPorId($id))]);
} catch (PDOException $e) {
    error_log('APAD banco de dados: ' . $e->getMessage());
    // 1048 = coluna não aceita NULL: acontece se o banco foi criado antes de a foto virar opcional
    if ((int) ($e->errorInfo[1] ?? 0) === 1048 && stripos($e->getMessage(), 'foto') !== false) {
        falhar('A coluna "foto" do banco ainda não aceita vazio. Execute no MySQL: ALTER TABLE animais MODIFY foto VARCHAR(255) NULL;', 500);
    }
    falhar('Erro ao acessar o banco de dados.' . (DEPURAR_ERROS ? ' Detalhe: ' . $e->getMessage() : ' Tente novamente.'), 500);
}
