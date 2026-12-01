// Animais vindos do MySQL (consulta.php escreve a lista em window.ANIMAIS_BD)
const ANIMAIS = window.ANIMAIS_BD || [];

const POR_PAGINA = 12; // grade 4x3
const PASTA_FOTOS = "imagens/animaisadocao/";

const form = document.getElementById("formFiltros");
const grade = document.getElementById("grade");
const vazio = document.getElementById("vazio");
const paginacao = document.getElementById("paginacao");

let filtrados = ANIMAIS.slice();
let pagina = 1;

// Evita HTML injetado por textos digitados no cadastro
function esc(t) {
    return String(t).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}

// Ícone usado quando o animal não tem foto
function iconeEspecie(a) {
    return a.especie === "Gato" ? "fa-cat" : "fa-dog";
}

function fotoCard(a) {
    if (!a.foto) {
        return '<div class="semFoto" role="img" aria-label="Sem foto de ' + esc(a.nome) + '"><i class="fa-solid ' + iconeEspecie(a) + '"></i></div>';
    }
    return '<img src="' + PASTA_FOTOS + esc(a.foto) + '" alt="Foto de ' + esc(a.nome) + '" loading="lazy">';
}

function idadeTxt(a) {
    if (a.faixa === "filhote") return "Filhote";
    return a.faixa.charAt(0).toUpperCase() + a.faixa.slice(1, -1) + (a.sexo === "Fêmea" ? "a" : "o");
}

function castTxt(a) {
    return a.castrado ? (a.sexo === "Fêmea" ? "Castrada" : "Castrado") : "Não castrado";
}

function porteTxt(a) {
    const nomes = { P: "Pequeno", M: "Médio", G: "Grande" };
    return a.porte.split("/").map(p => nomes[p]).join("/");
}

function rotulo(a) {
    return a.sexo + " · " + idadeTxt(a) + " · " + castTxt(a) + " · Porte " + a.porte;
}

function valores(chave) {
    return [...document.querySelectorAll('details[data-filtro="' + chave + '"] input:checked')].map(i => i.value);
}

function atualizarResumos() {
    document.querySelectorAll("details.multi").forEach(d => {
        const marcados = [...d.querySelectorAll("input:checked")];
        const resumo = d.querySelector("summary");
        if (marcados.length === 0) resumo.textContent = d.dataset.padrao;
        else if (marcados.length === 1) resumo.textContent = marcados[0].parentElement.textContent.trim();
        else resumo.textContent = marcados.length + " selecionados";
    });
}

function aplicarFiltros() {
    const nome = document.getElementById("fNome").value.trim().toLowerCase();
    const esp = valores("especie"), por = valores("porte"), fai = valores("faixa"),
          sex = valores("sexo"), cas = valores("castrado");

    filtrados = ANIMAIS.filter(a =>
        (!nome || a.nome.toLowerCase().includes(nome)) &&
        (!esp.length || esp.includes(a.especie)) &&
        (!por.length || a.porte.split("/").some(p => por.includes(p))) &&
        (!fai.length || fai.includes(a.faixa)) &&
        (!sex.length || sex.includes(a.sexo)) &&
        (!cas.length || cas.includes(a.castrado ? "sim" : "nao"))
    );
    pagina = 1;
    atualizarResumos();
    desenhar();
}

function desenhar() {
    const total = filtrados.length;
    const paginas = Math.max(1, Math.ceil(total / POR_PAGINA));
    const inicio = (pagina - 1) * POR_PAGINA;
    const lista = filtrados.slice(inicio, inicio + POR_PAGINA);

    grade.innerHTML = lista.map(a =>
        '<article class="card">' +
        fotoCard(a) +
        '<div class="info"><h2>' + esc(a.nome) + '</h2><p>' + rotulo(a) + '</p>' +
        '<div class="botoes"><button type="button" class="btnAdotar" data-n="' + ANIMAIS.indexOf(a) + '">Ver detalhes</button>' +
        '<button type="button" class="btnAdotar cheio" data-adotar="' + ANIMAIS.indexOf(a) + '">Quero adotar</button></div></div>' +
        '</article>'
    ).join("");
    vazio.hidden = total !== 0 || window.ERRO_BANCO === true;

    let html = '<button class="pg" data-p="' + (pagina - 1) + '"' + (pagina === 1 ? " disabled" : "") + '>Anterior</button>';
    for (let i = 1; i <= paginas; i++) {
        html += '<button class="pg" data-p="' + i + '"' + (i === pagina ? ' aria-current="page"' : "") + '>' + i + '</button>';
    }
    html += '<button class="pg" data-p="' + (pagina + 1) + '"' + (pagina === paginas ? " disabled" : "") + '>Próxima</button>';
    paginacao.innerHTML = html;
}

paginacao.addEventListener("click", e => {
    const p = e.target.dataset.p;
    if (!p) return;
    pagina = Number(p);
    desenhar();
    document.querySelector(".registros").scrollIntoView();
});

form.addEventListener("submit", e => { e.preventDefault(); aplicarFiltros(); });
form.addEventListener("input", aplicarFiltros);
form.addEventListener("reset", () => setTimeout(aplicarFiltros, 0));

desenhar();

// Fecha a lista aberta ao clicar fora ou apertar Esc
document.addEventListener("click", e => {
    document.querySelectorAll("details.multi[open]").forEach(d => { if (!d.contains(e.target)) d.open = false; });
});
document.addEventListener("keydown", e => {
    if (e.key === "Escape") document.querySelectorAll("details.multi[open]").forEach(d => d.open = false);
});

// Janela de detalhes
const modal = document.getElementById("modalDetalhes");
let animalAtual = null;

function abrirDetalhes(a) {
    const t = (id, v) => { document.getElementById(id).textContent = v; };
    const avatar = document.getElementById("mAvatar");
    if (a.foto) {
        avatar.style.backgroundImage = 'url("' + encodeURI(PASTA_FOTOS + a.foto) + '")';
        avatar.classList.remove("semFoto");
        avatar.innerHTML = "";
    } else {
        avatar.style.backgroundImage = "none";
        avatar.classList.add("semFoto");
        avatar.innerHTML = '<i class="fa-solid ' + iconeEspecie(a) + '"></i>';
    }
    avatar.setAttribute("aria-label", "Foto de " + a.nome);
    t("mTitulo", a.nome);
    t("mEspecie", a.especie);
    t("mSexo", a.sexo);
    t("mIdade", idadeTxt(a));
    t("mPorte", porteTxt(a));
    t("mCastrado", castTxt(a));
    t("mResgate", a.resgate || "Não informado");
    t("mSobre", "Sobre " + a.nome);
    t("mHistoria", a.historia || "");
    animalAtual = a;
    modal.showModal();
}

grade.addEventListener("click", e => {
    const btn = e.target.closest("[data-n]");
    if (btn) abrirDetalhes(ANIMAIS[Number(btn.dataset.n)]);
});
document.getElementById("mFechar").addEventListener("click", () => modal.close());
modal.addEventListener("click", e => { if (e.target === modal) modal.close(); });

// Formulário de adoção
const modalAdocao = document.getElementById("modalAdocao");
const formAdocao = document.getElementById("formAdocao");
const aStatus = document.getElementById("aStatus");

function abrirAdocao(a) {
    animalAtual = a;
    formAdocao.reset();
    aStatus.textContent = "";
    document.getElementById("aSub").textContent =
        "Preencha seus dados para a APAD conhecer você e entender se este lar combina com " + a.nome + ".";
    modalAdocao.showModal();
}

function mensagemWhats(a, f) {
    const v = n => (f.get(n) || "").toString().trim() || "-";
    const nasc = v("nascimento").split("-").reverse().join("/");
    return [
        "Olá! Tenho interesse em adotar " + (a.sexo === "Fêmea" ? "a " : "o ") + a.nome + ".",
        "",
        "Nome: " + v("nome"),
        "Nascimento: " + nasc,
        "Telefone: " + v("telefone"),
        "Endereço: " + v("endereco"),
        "Residência: " + v("residencia"),
        "Adultos: " + v("adultos") + " | Crianças: " + v("criancas"),
        "Porte desejado: " + v("porte"),
        "Outros animais em casa: " + v("outros"),
        "Disponibilidade para visita: " + v("visita")
    ].join("\n");
}

grade.addEventListener("click", e => {
    const btn = e.target.closest("[data-adotar]");
    if (btn) abrirAdocao(ANIMAIS[Number(btn.dataset.adotar)]);
});

document.getElementById("mAdotar").addEventListener("click", () => {
    modal.close();
    abrirAdocao(animalAtual);
});

const aWhats = document.getElementById("aWhats");

// Registra a solicitação no banco (adocao_solicitar.php). Devolve true se gravou.
async function registrarSolicitacao(a, dados) {
    dados.set("animal_id", a.id);
    try {
        const resp = await fetch("adocao_solicitar.php", { method: "POST", body: dados, credentials: "same-origin" });
        const json = await resp.json();
        if (!json.ok) {
            aStatus.textContent = (json.erros || ["Não foi possível registrar a solicitação."]).join("\n");
            return false;
        }
        return true;
    } catch (err) {
        aStatus.textContent = "Não foi possível falar com o servidor. Verifique a conexão e tente novamente.";
        return false;
    }
}

aWhats.addEventListener("click", async () => {
    if (!formAdocao.reportValidity()) return;
    // A solicitação vai para o WhatsApp do responsável cadastrado neste animal (55 + DDD + número)
    const fone = String(animalAtual.responsavelTelefone || "").replace(/\D/g, "");
    if (fone.length < 10) {
        aStatus.textContent = "Este animal está sem telefone de responsável cadastrado. Fale com a APAD pelo Instagram.";
        return;
    }

    // Abre a aba já no clique (senão o navegador bloqueia o pop-up depois do fetch) e só
    // direciona para o WhatsApp depois que o registro foi gravado no banco.
    const aba = window.open("", "_blank");
    if (aba) aba.opener = null;

    const dados = new FormData(formAdocao);
    aWhats.disabled = true;
    aStatus.textContent = "Registrando sua solicitação...";
    const gravou = await registrarSolicitacao(animalAtual, dados);
    aWhats.disabled = false;

    if (!gravou) {
        if (aba) aba.close();
        return;
    }
    aStatus.textContent = "";
    const url = "https://wa.me/55" + fone + "?text=" + encodeURIComponent(mensagemWhats(animalAtual, dados));
    if (aba) aba.location.href = url; else window.location.href = url; // pop-up bloqueado: abre nesta aba
    modalAdocao.close();
});

document.getElementById("aMais").addEventListener("click", () => {
    modalAdocao.close();
    abrirDetalhes(animalAtual);
});

// O envio é feito só pelo botão "Enviar pelo WhatsApp"; impede o envio padrão do formulário (Enter)
formAdocao.addEventListener("submit", e => e.preventDefault());

document.getElementById("aFechar").addEventListener("click", () => modalAdocao.close());
modalAdocao.addEventListener("click", e => { if (e.target === modalAdocao) modalAdocao.close(); });

// Cadastro / alteração / exclusão de animal (botões e janela só existem para funcionário logado)
const btnNovo = document.getElementById("btnNovoAnimal");
if (btnNovo) {
    const MESES = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho", "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];
    const TAMANHO_MAX = 5 * 1024 * 1024;
    const modalCadastro = document.getElementById("modalCadastro");
    const formCadastro = document.getElementById("formCadastro");
    const cFoto = document.getElementById("cFoto");
    const cPrevia = document.getElementById("cPrevia");
    const cHistoria = document.getElementById("cHistoria");
    const cContador = document.getElementById("cContador");
    const cStatus = document.getElementById("cStatus");
    const cTitulo = document.getElementById("cTitulo");
    const cSub = document.getElementById("cSub");
    const cFotoDica = document.getElementById("cFotoDica");
    const cLimpar = document.getElementById("cLimpar");
    const cExcluir = document.getElementById("cExcluir");
    const DICA_NOVA = cFotoDica.textContent;
    let urlPrevia = null;
    let emEdicao = null; // animal sendo alterado (null = cadastro novo)

    // (47) 99999-9999 enquanto digita; no banco ficam só os dígitos
    function formatarTelefone(v) {
        const d = String(v).replace(/\D/g, "").slice(0, 11);
        if (d.length === 0) return "";
        if (d.length <= 2) return "(" + d;
        if (d.length <= 6) return "(" + d.slice(0, 2) + ") " + d.slice(2);
        if (d.length <= 10) return "(" + d.slice(0, 2) + ") " + d.slice(2, 6) + "-" + d.slice(6);
        return "(" + d.slice(0, 2) + ") " + d.slice(2, 7) + "-" + d.slice(7);
    }

    const cRespTel = document.getElementById("cRespTel");
    cRespTel.addEventListener("input", () => { cRespTel.value = formatarTelefone(cRespTel.value); });

    function limparPrevia() {
        if (urlPrevia) { URL.revokeObjectURL(urlPrevia); urlPrevia = null; }
        cPrevia.hidden = true;
    }

    function mostrarFotoAtual() {
        if (!emEdicao.foto) { cPrevia.hidden = true; return; } // sem foto: nada a mostrar
        cPrevia.src = PASTA_FOTOS + emEdicao.foto;
        cPrevia.hidden = false;
    }

    function atualizarContador() {
        cContador.textContent = cHistoria.value.length + " / 3000";
    }

    // Preenche o formulário com os dados do animal (modo alteração)
    function preencher(a) {
        const f = formCadastro.elements;
        f.nome.value = a.nome;
        f.especie.value = a.especie;
        f.sexo.value = a.sexo;
        f.faixa.value = a.faixa;
        f.porte.value = a.porte;
        f.castrado.value = a.castrado ? "sim" : "nao";
        const [mes, ano] = (a.resgate || "").split(" ");
        const m = MESES.indexOf(mes);
        f.resgate.value = (m >= 0 && ano) ? ano + "-" + String(m + 1).padStart(2, "0") : "";
        f.historia.value = a.historia || "";
        f.responsavel_nome.value = a.responsavelNome || "";
        f.responsavel_telefone.value = formatarTelefone(a.responsavelTelefone || "");
        mostrarFotoAtual();
    }

    function abrirCadastro(a) {
        emEdicao = a || null;
        const editando = emEdicao !== null;
        formCadastro.reset();
        limparPrevia();
        formCadastro.elements.animal_id.value = editando ? a.id : "";
        cTitulo.textContent = editando ? "Alterar cadastro" : "Adicionar animal";
        cSub.textContent = editando ? "Altere os dados de " + a.nome + " e grave." : "Cadastre quem está esperando por um lar.";
        cFotoDica.textContent = (editando && a.foto) ? "Deixe em branco para manter a foto atual. JPG, PNG ou WEBP, até 5 MB." : DICA_NOVA;
        cLimpar.textContent = editando ? "Desfazer alterações" : "Limpar";
        cExcluir.hidden = !editando;
        if (editando) preencher(a);
        atualizarContador();
        cStatus.textContent = "";
        modalCadastro.showModal();
    }

    btnNovo.addEventListener("click", () => abrirCadastro(null));

    // Botão "Alterar cadastro" da janela de detalhes
    document.getElementById("mEditar").addEventListener("click", () => {
        const a = animalAtual;
        modal.close();
        abrirCadastro(a);
    });

    cFoto.addEventListener("change", () => {
        const arq = cFoto.files[0];
        cFoto.setCustomValidity("");
        limparPrevia();
        if (!arq) { if (emEdicao) mostrarFotoAtual(); return; }
        if (arq.size > TAMANHO_MAX) {
            cFoto.setCustomValidity("A foto é grande demais (máximo 5 MB).");
            cFoto.reportValidity();
            if (emEdicao) mostrarFotoAtual();
            return;
        }
        urlPrevia = URL.createObjectURL(arq);
        cPrevia.src = urlPrevia;
        cPrevia.hidden = false;
    });

    cHistoria.addEventListener("input", atualizarContador);

    formCadastro.addEventListener("reset", () => {
        setTimeout(() => {
            limparPrevia();
            if (emEdicao) preencher(emEdicao);
            atualizarContador();
            cStatus.textContent = "";
        }, 0);
    });

    // Envia ao servidor (animal_salvar.php). Devolve o JSON de sucesso ou null se deu erro.
    async function enviar(dados) {
        const botoes = formCadastro.querySelectorAll("button");
        botoes.forEach(b => { b.disabled = true; });
        cStatus.textContent = "Salvando...";
        try {
            const resp = await fetch("animal_salvar.php", { method: "POST", body: dados, credentials: "same-origin" });
            const json = await resp.json();
            if (!json.ok) {
                cStatus.textContent = (json.erros || ["Não foi possível concluir a operação."]).join("\n");
                return null;
            }
            cStatus.textContent = "";
            return json;
        } catch (err) {
            cStatus.textContent = "Não foi possível falar com o servidor. Verifique a conexão e tente novamente.";
            return null;
        } finally {
            botoes.forEach(b => { b.disabled = false; });
        }
    }

    function ordenarAnimais() {
        ANIMAIS.sort((x, y) => x.nome.localeCompare(y.nome, "pt-BR"));
    }

    // CREATE / UPDATE
    formCadastro.addEventListener("submit", async e => {
        e.preventDefault();
        const dados = new FormData(formCadastro);
        dados.set("acao", "salvar");
        const r = await enviar(dados);
        if (!r) return;

        const novo = r.animal;
        const i = ANIMAIS.findIndex(x => x.id === novo.id);
        if (i >= 0) ANIMAIS[i] = novo; else ANIMAIS.push(novo);
        ordenarAnimais();
        aplicarFiltros();
        // Na alteração, ao fechar volta para os detalhes já com os dados novos
        emEdicao = emEdicao ? novo : null;
        modalCadastro.close();
    });

    // DELETE
    cExcluir.addEventListener("click", async () => {
        if (!emEdicao) return;
        if (!confirm("Excluir " + emEdicao.nome + "? Essa ação não pode ser desfeita.")) return;

        const dados = new FormData();
        dados.set("csrf", formCadastro.elements.csrf.value);
        dados.set("acao", "excluir");
        dados.set("animal_id", emEdicao.id);
        const r = await enviar(dados);
        if (!r) return;

        const i = ANIMAIS.findIndex(x => x.id === emEdicao.id);
        if (i >= 0) ANIMAIS.splice(i, 1);
        aplicarFiltros();
        emEdicao = null; // animal não existe mais: não reabre os detalhes
        modalCadastro.close();
        if (r.mensagem) alert(r.mensagem);
    });

    document.getElementById("cFechar").addEventListener("click", () => modalCadastro.close());
    document.getElementById("cCancelar").addEventListener("click", () => modalCadastro.close());
    modalCadastro.addEventListener("click", e => { if (e.target === modalCadastro) modalCadastro.close(); });

    // Ao fechar a alteração (×, Cancelar, clique fora ou Esc), volta para os detalhes do animal
    modalCadastro.addEventListener("close", () => {
        if (!emEdicao) return;
        const a = emEdicao;
        emEdicao = null;
        abrirDetalhes(a);
    });
}
