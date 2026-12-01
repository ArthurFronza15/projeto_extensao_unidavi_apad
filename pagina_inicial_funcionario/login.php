<?php
require __DIR__ . '/auth.php';

if (estaLogado()) {
    header('Location: consulta.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(tokenCsrf(), $_POST['csrf'] ?? '')) {
        $erro = 'Sessão expirada. Tente novamente.';
    } elseif (tentarLogin(trim($_POST['usuario'] ?? ''), $_POST['senha'] ?? '')) {
        header('Location: consulta.php');
        exit;
    } else {
        $erro = 'Usuário ou senha inválidos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar - APAD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="consulta.css">
</head>

<body class="paginaLogin">
    <main class="loginCaixa">
        <a href="consulta.php"><img src="imagens/apad logo.png" alt="APAD" class="loginLogo"></a>
        <h1>Área do funcionário</h1>
        <p class="loginSub">Entre para adicionar e alterar animais.</p>

        <?php if ($erro !== ''): ?>
            <p class="loginErro" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
            <label>Usuário
                <input type="text" name="usuario" required autofocus autocomplete="username">
            </label>
            <label>Senha
                <input type="password" name="senha" required autocomplete="current-password">
            </label>
            <button type="submit" class="btnCheio">Entrar</button>
        </form>

        <a class="loginVoltar" href="consulta.php">Voltar à consulta</a>
    </main>
</body>

</html>
