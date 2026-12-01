<?php
// Acesso aos dados das solicitações de adoção. Usa prepared statements.
require_once __DIR__ . '/conexao.php';

const LISTA_RESIDENCIAS = ['Casa própria', 'Casa alugada'];
const LISTA_PORTES_DESEJADOS = ['Pequeno', 'Médio', 'Grande'];

// O animal precisa existir e estar disponível para adoção
function animalDisponivel(int $animalId): bool
{
    $st = conectar()->prepare("SELECT COUNT(*) FROM animais WHERE id = :id AND status = 'disponivel'");
    $st->execute([':id' => $animalId]);
    return (int) $st->fetchColumn() > 0;
}

// CREATE: grava a solicitação (status inicial "nova", definido pelo banco). Retorna o id gerado.
function inserirSolicitacao(int $animalId, array $d): int
{
    $pdo = conectar();
    $st = $pdo->prepare(
        'INSERT INTO solicitacoes_adocao (animal_id, nome, data_nascimento, telefone, endereco, residencia,
                                          adultos, criancas, porte_desejado, outros_animais, disponibilidade_visita)
         VALUES (:animal, :nome, :nasc, :tel, :end, :res, :adultos, :criancas, :porte, :outros, :visita)'
    );
    $st->execute([
        ':animal'   => $animalId,
        ':nome'     => $d['nome'],
        ':nasc'     => $d['nascimento'],   // "AAAA-MM-DD"
        ':tel'      => $d['telefone'],     // só dígitos, com DDD
        ':end'      => $d['endereco'],
        ':res'      => $d['residencia'],
        ':adultos'  => $d['adultos'],
        ':criancas' => $d['criancas'],
        ':porte'    => $d['porte'],        // Pequeno/Médio/Grande ou null
        ':outros'   => $d['outros'] ? 1 : 0,
        ':visita'   => $d['visita'],       // texto ou null
    ]);
    return (int) $pdo->lastInsertId();
}
