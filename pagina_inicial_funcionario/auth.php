<?php
// Autenticação genérica por sessão (temporária).
// Depois, troque por consulta ao banco (tabela usuarios) com password_verify().
const USUARIO_ADMIN = 'admin';
const SENHA_ADMIN   = 'admin123';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function estaLogado(): bool
{
    return !empty($_SESSION['usuario']);
}

// Use no início de qualquer página ou ação que só funcionário pode acessar
// (ex.: cadastro e edição de animais). Esconder o botão não basta: o servidor também precisa barrar.
function exigirLogin(): void
{
    if (!estaLogado()) {
        header('Location: login.php');
        exit;
    }
}

function tentarLogin(string $usuario, string $senha): bool
{
    if (hash_equals(USUARIO_ADMIN, $usuario) && hash_equals(SENHA_ADMIN, $senha)) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuario;
        return true;
    }
    return false;
}

function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
