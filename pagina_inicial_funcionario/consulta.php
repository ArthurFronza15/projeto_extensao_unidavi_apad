<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/animais.php';

// Animais vindos do MySQL. Funcionário logado recebe também o id (para alterar/excluir).
$animais = [];
$erroBanco = false;
try {
    $animais = listarAnimais(estaLogado());
} catch (PDOException $e) {
    error_log('APAD banco de dados: ' . $e->getMessage());
    $erroBanco = true;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animais para adoção - APAD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="consulta.css">
</head>

<body>
    <header class="capa">
        <div class="capaTopo">
            <?php if (estaLogado()): ?>
                <span class="ola">Olá, <?= htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8') ?></span>
                <a class="btnLogin sair" href="logout.php">Sair</a>
            <?php else: ?>
                <a class="btnLogin" href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Entrar</a>
            <?php endif; ?>
        </div>
        <div class="capaContent">
            <a href="../pagina_inicial_visitante/index.php"><img id="logo" src="imagens/apad logo.png" alt="APAD"></a>
            <h1>Animais para adoção</h1>
            <p>Conheça quem está esperando por um lar</p>
            <a class="voltar" href="../pagina_inicial_visitante/index.php">Voltar ao início</a>
        </div>
    </header>

    <!-- Filtros (fica fixo ao rolar a página) -->
    <section class="filtros">
        <?php if (estaLogado()): ?>
        <div class="filtrosTopo">
            <!-- Ações de manutenção: só aparecem para funcionários logados. -->
            <button type="button" id="btnNovoAnimal" class="btnNovo"><i class="fa-solid fa-plus"></i> Adicionar animal</button>
        </div>
        <?php endif; ?>
        <form id="formFiltros" class="barra">
            <label class="busca">Buscar por nome
                <input type="search" id="fNome" placeholder="Ex.: Rambo, Balu">
            </label>
            <div class="campo">
                <span class="tit">Espécie</span>
                <details class="multi" data-filtro="especie" data-padrao="Todas">
                    <summary>Todas</summary>
                    <div class="opcoes">
                    <label><input type="checkbox" value="Cachorro"> Cachorro</label>
                    <label><input type="checkbox" value="Gato"> Gato</label>
                    </div>
                </details>
            </div>
            <div class="campo">
                <span class="tit">Porte</span>
                <details class="multi" data-filtro="porte" data-padrao="Todos">
                    <summary>Todos</summary>
                    <div class="opcoes">
                    <label><input type="checkbox" value="P"> Pequeno</label>
                    <label><input type="checkbox" value="M"> Médio</label>
                    <label><input type="checkbox" value="G"> Grande</label>
                    </div>
                </details>
            </div>
            <div class="campo">
                <span class="tit">Idade</span>
                <details class="multi" data-filtro="faixa" data-padrao="Qualquer">
                    <summary>Qualquer</summary>
                    <div class="opcoes">
                    <label><input type="checkbox" value="filhote"> Filhote</label>
                    <label><input type="checkbox" value="adulto"> Adulto</label>
                    <label><input type="checkbox" value="idoso"> Idoso</label>
                    </div>
                </details>
            </div>
            <div class="campo">
                <span class="tit">Sexo</span>
                <details class="multi" data-filtro="sexo" data-padrao="Todos">
                    <summary>Todos</summary>
                    <div class="opcoes">
                    <label><input type="checkbox" value="Fêmea"> Fêmea</label>
                    <label><input type="checkbox" value="Macho"> Macho</label>
                    </div>
                </details>
            </div>
            <div class="campo">
                <span class="tit">Castrado</span>
                <details class="multi" data-filtro="castrado" data-padrao="Todos">
                    <summary>Todos</summary>
                    <div class="opcoes">
                    <label><input type="checkbox" value="sim"> Sim</label>
                    <label><input type="checkbox" value="nao"> Não</label>
                    </div>
                </details>
            </div>
            <div class="acoes">
                <button type="submit" class="btnCheio">Filtrar</button>
                <button type="reset" class="btnVazado">Limpar</button>
            </div>
        </form>
    </section>

    <!-- Registros: grade 4x3 (12 por página). Depois os dados virão do MySQL via PHP. -->
    <main class="registros">
        <div class="grade" id="grade"></div>
        <?php if ($erroBanco): ?>
        <p class="vazio">Não foi possível carregar os animais agora. Tente novamente em instantes.</p>
        <?php endif; ?>
        <p class="vazio" id="vazio" hidden>Nenhum animal encontrado com esses filtros. Clique em Limpar para ver todos.</p>
    </main>

    <!-- Paginação -->
    <nav class="paginacao" id="paginacao" aria-label="Paginação"></nav>

    <footer class="footer">
        <div class="upperBarContent">
            <a href="../pagina_inicial_visitante/index.php"><img id="LogoApad" src="imagens/apad logo.png" alt="APAD"></a>
            <h1>APAD - Associação Protetora dos Animais Desamparados</h1>
            <div id="icons">
                <a href="https://www.facebook.com/apadrsl" target="_blank" aria-label="Facebook"><i class="fa-brands fa-facebook fa-2xl" style="color: #972849;"></i></a>
                <a href="https://www.instagram.com/apadrsl" target="_blank" aria-label="Instagram"><i class="fa-brands fa-instagram fa-2xl" style="color: #972849;"></i></a>
            </div>
        </div>
    </footer>

    <!-- Detalhes do animal (perfil) -->
    <dialog id="modalDetalhes" aria-labelledby="mTitulo">
        <div class="mCapa">
            <button type="button" id="mFechar" class="fechar" aria-label="Fechar">&times;</button>
        </div>
        <div class="perfil">
            <aside class="perfilLado">
                <div class="avatar" id="mAvatar" role="img" aria-label=""></div>
                <h2 id="mTitulo"></h2>
                <div class="selos">
                    <span class="selo ok"><i class="fa-solid fa-circle-check"></i> Disponível para adoção</span>
                    <span class="selo" id="mEspecie"></span>
                </div>
                <dl class="campos">
                    <div><dt>Sexo</dt><dd id="mSexo"></dd></div>
                    <div><dt>Idade</dt><dd id="mIdade"></dd></div>
                    <div><dt>Porte</dt><dd id="mPorte"></dd></div>
                    <div><dt>Castração</dt><dd id="mCastrado"></dd></div>
                    <div class="larga"><dt>Resgate</dt><dd id="mResgate"></dd></div>
                </dl>
                <?php if (estaLogado()): ?>
                <button type="button" class="btnAdotar" id="mEditar"><i class="fa-solid fa-pen"></i> Alterar cadastro</button>
                <?php endif; ?>
            </aside>
            <section class="perfilBio">
                <div class="bioTopo">
                    <h3 id="mSobre">Sobre</h3>
                    <button type="button" class="btnAdotar cheio" id="mAdotar">Quero adotar</button>
                </div>
                <p id="mHistoria"></p>
            </section>
        </div>
    </dialog>

    <!-- Formulário de adoção -->
    <dialog id="modalAdocao" aria-labelledby="aTitulo">
        <form id="formAdocao" class="formAdocao">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="aTopo">
                <div>
                    <h2 id="aTitulo">Formulário de adoção</h2>
                    <p id="aSub" class="aSub"></p>
                </div>
                <button type="button" id="aFechar" class="aFechar" aria-label="Fechar">&times;</button>
            </div>

            <h3>Seus dados</h3>
            <label>Nome completo
                <input type="text" name="nome" required autocomplete="name">
            </label>
            <div class="duas">
                <label>Data de nascimento
                    <input type="date" name="nascimento" required>
                </label>
                <label>Telefone para contato
                    <input type="tel" name="telefone" placeholder="(47) 99999-9999" required autocomplete="tel">
                </label>
            </div>
            <label>Endereço
                <input type="text" name="endereco" placeholder="Rua, número, bairro, cidade" required autocomplete="street-address">
            </label>

            <h3>Sua casa</h3>
            <fieldset>
                <legend>Tipo de residência</legend>
                <div class="opcoesRadio">
                    <label class="opc"><input type="radio" name="residencia" value="Casa própria" required> Casa própria</label>
                    <label class="opc"><input type="radio" name="residencia" value="Casa alugada"> Casa alugada</label>
                </div>
            </fieldset>
            <div class="duas">
                <label>Adultos na casa
                    <input type="number" name="adultos" min="1" value="1">
                </label>
                <label>Crianças na casa
                    <input type="number" name="criancas" min="0" value="0">
                </label>
            </div>
            <fieldset>
                <legend>Porte do animal desejado</legend>
                <div class="opcoesRadio">
                    <label class="opc"><input type="radio" name="porte" value="Pequeno"> Pequena</label>
                    <label class="opc"><input type="radio" name="porte" value="Médio"> Média</label>
                    <label class="opc"><input type="radio" name="porte" value="Grande"> Grande</label>
                </div>
            </fieldset>
            <fieldset>
                <legend>Possui outros animais em casa?</legend>
                <div class="opcoesRadio">
                    <label class="opc"><input type="radio" name="outros" value="Sim"> Sim</label>
                    <label class="opc"><input type="radio" name="outros" value="Não" checked> Não</label>
                </div>
            </fieldset>

            <h3>Visita</h3>
            <label>Disponibilidade para visita
                <textarea name="visita" rows="3" placeholder="Ex.: sábados pela manhã ou quartas depois das 18h"></textarea>
            </label>

            <p id="aStatus" class="aStatus" role="status"></p>
            <div class="aAcoes">
                <button type="button" id="aWhats" class="btnWhats">Enviar pelo WhatsApp</button>
                <button type="button" id="aMais" class="btnContorno">Mais informações do animal</button>
            </div>
        </form>
    </dialog>

    <?php if (estaLogado()): ?>
    <!-- Cadastro de animal (só é desenhado para funcionário logado) -->
    <dialog id="modalCadastro" aria-labelledby="cTitulo">
        <form id="formCadastro" class="formAdocao">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="animal_id" value="">
            <div class="aTopo">
                <div>
                    <h2 id="cTitulo">Adicionar animal</h2>
                    <p class="aSub" id="cSub">Cadastre quem está esperando por um lar.</p>
                </div>
                <button type="button" id="cFechar" class="aFechar" aria-label="Fechar">&times;</button>
            </div>

            <h3>Identificação</h3>
            <label>Nome
                <input type="text" name="nome" maxlength="60" required placeholder="Ex.: Rambo">
            </label>
            <div class="duas">
                <label>Espécie
                    <select name="especie" required>
                        <option value="" selected disabled>Selecione</option>
                        <option value="Cachorro">Cachorro</option>
                        <option value="Gato">Gato</option>
                    </select>
                </label>
                <label>Sexo
                    <select name="sexo" required>
                        <option value="" selected disabled>Selecione</option>
                        <option value="Fêmea">Fêmea</option>
                        <option value="Macho">Macho</option>
                    </select>
                </label>
            </div>

            <h3>Características</h3>
            <div class="duas">
                <label>Idade
                    <select name="faixa" required>
                        <option value="" selected disabled>Selecione</option>
                        <option value="filhote">Filhote</option>
                        <option value="adulto">Adulto</option>
                        <option value="idoso">Idoso</option>
                    </select>
                </label>
                <label>Porte
                    <select name="porte" required>
                        <option value="" selected disabled>Selecione</option>
                        <option value="P">Pequeno</option>
                        <option value="P/M">Pequeno/Médio</option>
                        <option value="M">Médio</option>
                        <option value="M/G">Médio/Grande</option>
                        <option value="G">Grande</option>
                    </select>
                </label>
            </div>
            <div class="duas">
                <label>Castrado
                    <select name="castrado" required>
                        <option value="" selected disabled>Selecione</option>
                        <option value="sim">Sim</option>
                        <option value="nao">Não</option>
                    </select>
                </label>
                <label><span>Mês do resgate <small>(opcional)</small></span>
                    <input type="month" name="resgate" min="1990-01" max="<?= date('Y-m') ?>">
                </label>
            </div>

            <h3>Responsável pelo animal</h3>
            <div class="duas">
                <label>Nome do responsável
                    <input type="text" name="responsavel_nome" maxlength="100" required autocomplete="off" placeholder="Ex.: Maria Silva">
                </label>
                <label>Telefone (WhatsApp)
                    <input type="tel" name="responsavel_telefone" id="cRespTel" required autocomplete="off" inputmode="numeric"
                           placeholder="(47) 99999-9999" pattern="\(\d{2}\) \d{4,5}-\d{4}" title="Informe o DDD e o número. Ex.: (47) 99999-9999">
                </label>
            </div>
            <p class="aNota">As solicitações de adoção deste animal são enviadas por WhatsApp para este número.</p>

            <h3>Foto e história</h3>
            <label><span>Foto do animal <small>(opcional)</small></span>
                <input type="file" name="foto" id="cFoto" accept="image/jpeg,image/png,image/webp">
                <small id="cFotoDica">Sem foto, o site mostra um ícone de cachorro ou gato. JPG, PNG ou WEBP, até 5 MB; pode ser a arte de divulgação ou uma foto na vertical.</small>
            </label>
            <img id="cPrevia" class="fotoPrevia" alt="Pré-visualização da foto" hidden>
            <label><span>História <small>(opcional)</small></span>
                <textarea name="historia" id="cHistoria" rows="6" maxlength="3000" placeholder="Conte como o animal foi resgatado, como é o jeitinho dele e que tipo de lar combina com ele."></textarea>
                <small id="cContador">0 / 3000</small>
            </label>

            <p id="cStatus" class="aStatus" role="status"></p>
            <div class="aAcoes">
                <button type="button" id="cExcluir" class="btnPerigo" hidden>Excluir animal</button>
                <button type="button" id="cCancelar" class="btnContorno">Cancelar</button>
                <button type="reset" class="btnContorno" id="cLimpar">Limpar</button>
                <button type="submit" class="btnCheio">Gravar</button>
            </div>
        </form>
    </dialog>
    <?php endif; ?>

    <script>
        window.ERRO_BANCO = <?= $erroBanco ? 'true' : 'false' ?>;
        window.ANIMAIS_BD = <?= json_encode($animais, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?>;
    </script>
    <script src="consulta.js"></script>
</body>

</html>