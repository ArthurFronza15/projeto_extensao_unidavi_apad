<?php
// Dados de acesso ao MySQL. Ajuste para o seu servidor.
// Em produção, use um usuário próprio do MySQL (não o root) só com permissão no banco "apad",
// e deixe este arquivo fora da pasta pública do site, se possível.
const DB_HOST    = 'localhost';
const DB_NOME    = 'apad';
const DB_USUARIO = 'root';
const DB_SENHA   = '';

// Enquanto estiver desenvolvendo, deixe true: a tela de cadastro mostra o motivo real do erro do banco.
// Ao publicar o site, troque para false (o detalhe fica só no log de erros do PHP).
const DEPURAR_ERROS = true;

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
            DB_USUARIO,
            DB_SENHA,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // consultas preparadas de verdade
            ]
        );
    }
    return $pdo;
}
