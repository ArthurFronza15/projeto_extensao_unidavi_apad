<?php
// Acesso aos dados dos animais (CRUD). Todas as consultas usam prepared statements.
require_once __DIR__ . '/conexao.php';

const PASTA_FOTOS_DISCO = __DIR__ . '/imagens/animaisadocao/';

// Valores aceitos (os mesmos das listas da tela de cadastro e dos ENUMs do banco)
const LISTA_ESPECIES = ['Cachorro', 'Gato'];
const LISTA_SEXOS    = ['Macho', 'Fêmea'];
const LISTA_FAIXAS   = ['filhote', 'adulto', 'idoso'];
const LISTA_PORTES   = ['P', 'P/M', 'M', 'M/G', 'G'];
const LISTA_MESES    = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

// "2024-08-01" -> "Agosto 2024"
function resgateTexto(?string $data): string
{
    if (!$data || !preg_match('/^(\d{4})-(\d{2})-/', $data, $m)) {
        return '';
    }
    return LISTA_MESES[(int) $m[2] - 1] . ' ' . $m[1];
}

// Linha do banco -> formato que o consulta.js espera
function linhaParaJs(array $r): array
{
    $a = [
        'nome'     => $r['nome'],
        'especie'  => $r['especie'],
        'sexo'     => $r['sexo'],
        'faixa'    => $r['faixa'],
        'porte'    => $r['porte'],
        'castrado' => (bool) $r['castrado'],
        'foto'     => (string) ($r['foto'] ?? ''), // vazio = sem foto
        'resgate'  => resgateTexto($r['data_resgate'] ?? null),
        'historia' => (string) ($r['historia'] ?? ''),
        // Telefone do responsável (só dígitos, com DDD): o botão "Quero adotar" envia o WhatsApp para ele
        'responsavelTelefone' => (string) ($r['responsavel_telefone'] ?? ''),
    ];
    if (isset($r['id'])) {
        $a['id'] = (int) $r['id'];
    }
    if (isset($r['responsavel_nome'])) { // o nome do responsável não é público: só vem na leitura do funcionário
        $a['responsavelNome'] = $r['responsavel_nome'];
    }
    return $a;
}

// READ (lista da consulta).
// Visitante: usa a view vw_animais_adocao (só o que o site mostra; o id serve para registrar a solicitação de adoção).
// Funcionário logado: lê a tabela, incluindo o nome do responsável, necessário para alterar e excluir.
function listarAnimais(bool $comId): array
{
    $sql = $comId
        ? "SELECT id, nome, especie, sexo, faixa_etaria AS faixa, porte, castrado, data_resgate, foto, historia,
                  responsavel_nome, responsavel_telefone
             FROM animais WHERE status = 'disponivel' ORDER BY nome"
        : 'SELECT id, nome, especie, sexo, faixa, porte, castrado, data_resgate, foto, historia, responsavel_telefone
             FROM vw_animais_adocao ORDER BY nome';
    return array_map('linhaParaJs', conectar()->query($sql)->fetchAll());
}

// READ (um animal, em formato de linha do banco)
function buscarAnimalPorId(int $id): ?array
{
    $st = conectar()->prepare(
        'SELECT id, nome, especie, sexo, faixa_etaria AS faixa, porte, castrado, data_resgate, foto, historia,
                responsavel_nome, responsavel_telefone
           FROM animais WHERE id = :id'
    );
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function parametrosAnimal(array $d): array
{
    return [
        ':nome'     => $d['nome'],
        ':especie'  => $d['especie'],
        ':sexo'     => $d['sexo'],
        ':faixa'    => $d['faixa'],
        ':porte'    => $d['porte'],
        ':castrado' => $d['castrado'] ? 1 : 0,
        ':resgate'  => $d['resgate'],  // "AAAA-MM-01" ou null
        ':historia' => $d['historia'], // texto ou null
        ':resp_nome' => $d['resp_nome'],
        ':resp_tel'  => $d['resp_tel'],   // só dígitos, com DDD
    ];
}

// CREATE
function inserirAnimal(array $d, ?string $foto): int
{
    $pdo = conectar();
    $st = $pdo->prepare(
        'INSERT INTO animais (nome, especie, sexo, faixa_etaria, porte, castrado, data_resgate, historia,
                              responsavel_nome, responsavel_telefone, foto)
         VALUES (:nome, :especie, :sexo, :faixa, :porte, :castrado, :resgate, :historia,
                 :resp_nome, :resp_tel, :foto)'
    );
    $st->execute(parametrosAnimal($d) + [':foto' => $foto]);
    return (int) $pdo->lastInsertId();
}

// UPDATE ($foto = null mantém a foto atual)
function atualizarAnimal(int $id, array $d, ?string $foto): void
{
    $sql = 'UPDATE animais SET nome = :nome, especie = :especie, sexo = :sexo, faixa_etaria = :faixa,
                   porte = :porte, castrado = :castrado, data_resgate = :resgate, historia = :historia,
                   responsavel_nome = :resp_nome, responsavel_telefone = :resp_tel'
         . ($foto !== null ? ', foto = :foto' : '')
         . ' WHERE id = :id';
    $params = parametrosAnimal($d) + [':id' => $id];
    if ($foto !== null) {
        $params[':foto'] = $foto;
    }
    conectar()->prepare($sql)->execute($params);
}

// DELETE. Se o animal já tem solicitações de adoção, o banco impede a exclusão
// (chave estrangeira); nesse caso ele é apenas inativado, preservando o histórico.
// Retorna 'excluido', 'inativado' ou 'inexistente'.
function excluirAnimal(int $id): string
{
    $pdo = conectar();
    $a = buscarAnimalPorId($id);
    if (!$a) {
        return 'inexistente';
    }
    try {
        $pdo->prepare('DELETE FROM animais WHERE id = :id')->execute([':id' => $id]);
        removerFotoSeSemUso($a['foto']);
        return 'excluido';
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) !== 1451) { // 1451 = linha referenciada por outra tabela
            throw $e;
        }
        $pdo->prepare("UPDATE animais SET status = 'inativo' WHERE id = :id")->execute([':id' => $id]);
        return 'inativado';
    }
}

// Apaga o arquivo da foto, a menos que outro animal ainda use o mesmo arquivo
function removerFotoSeSemUso(?string $arquivo): void
{
    if ($arquivo === null || $arquivo === '') {
        return; // animal sem foto
    }
    $arquivo = basename($arquivo);
    $st = conectar()->prepare('SELECT COUNT(*) FROM animais WHERE foto = :f');
    $st->execute([':f' => $arquivo]);
    $caminho = PASTA_FOTOS_DISCO . $arquivo;
    if ((int) $st->fetchColumn() === 0 && is_file($caminho)) {
        unlink($caminho);
    }
}
