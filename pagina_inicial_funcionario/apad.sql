-- =====================================================================
-- APAD - Associação Protetora dos Animais Desamparados
-- Banco de dados MySQL (compatível com MySQL 8 e MariaDB 10.4+/XAMPP)
--
-- Para executar:  mysql -u root -p < apad.sql
-- (ou importe o arquivo pelo phpMyAdmin)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS apad
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE apad;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1) Animais
--    Espécie, sexo, idade e porte são gravados direto aqui, com os mesmos
--    valores das listas da tela de cadastro (o ENUM recusa qualquer outro valor).
-- ---------------------------------------------------------------------
CREATE TABLE animais (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome           VARCHAR(60)  NOT NULL,
    especie        ENUM('Cachorro','Gato')                 NOT NULL,
    sexo           ENUM('Macho','Fêmea')                   NOT NULL,
    faixa_etaria   ENUM('filhote','adulto','idoso')        NOT NULL,
    porte          ENUM('P','P/M','M','M/G','G')           NOT NULL,
    castrado       TINYINT(1)   NOT NULL DEFAULT 0,
    data_resgate   DATE         NULL,       -- o site só mostra mês/ano; guarde sempre o dia 01
    historia       TEXT         NULL,       -- até 3000 caracteres (limite aplicado no formulário)
    foto           VARCHAR(255) NULL,       -- só o nome do arquivo, dentro de imagens/animaisadocao/; sem foto o site mostra um ícone
    status         ENUM('disponivel','em_processo','adotado','inativo') NOT NULL DEFAULT 'disponivel',
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_animais_nome (nome),
    KEY idx_animais_filtros (status, especie, porte, faixa_etaria, sexo, castrado)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) Solicitações de adoção (formulário "Quero adotar")
-- ---------------------------------------------------------------------
CREATE TABLE solicitacoes_adocao (
    id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    animal_id         INT UNSIGNED  NOT NULL,
    nome              VARCHAR(120)  NOT NULL,
    data_nascimento   DATE          NOT NULL,
    telefone          VARCHAR(20)   NOT NULL,
    endereco          VARCHAR(255)  NOT NULL,
    residencia        ENUM('Casa própria','Casa alugada') NOT NULL,
    adultos           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    criancas          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    porte_desejado    ENUM('Pequeno','Médio','Grande') NULL,
    outros_animais    TINYINT(1)    NOT NULL DEFAULT 0,
    disponibilidade_visita TEXT     NULL,
    status            ENUM('nova','em_contato','entrevista','aprovada','recusada','cancelada') NOT NULL DEFAULT 'nova',
    observacoes       TEXT          NULL,       -- anotações internas da equipe
    criado_em         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_solic_animal (animal_id),
    KEY idx_solic_status (status, criado_em),
    CONSTRAINT fk_solic_animal FOREIGN KEY (animal_id) REFERENCES animais (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_solic_adultos CHECK (adultos >= 1)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) View da tela de consulta: só o que o site mostra (filtros, cards e
--    janela de detalhes), apenas dos animais disponíveis para adoção.
--    Os nomes das colunas seguem o consulta.js (faixa, porte...).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_animais_adocao AS
SELECT  nome,
        especie,
        sexo,
        faixa_etaria AS faixa,
        porte,
        castrado,
        data_resgate,
        foto,
        historia
FROM    animais
WHERE   status = 'disponivel';

-- ---------------------------------------------------------------------
-- 4) Dados iniciais: animais que hoje estão fixos no consulta.js
-- ---------------------------------------------------------------------
INSERT INTO animais (nome, especie, sexo, faixa_etaria, porte, castrado, data_resgate, foto, historia) VALUES
    ('Rambo', 'Cachorro', 'Macho', 'adulto', 'G', 1, '2024-08-01', 'IMG_0490.JPEG', 'Oii gente, eu sou Rambo! 🐶🤎
Tenho nome de lutador por que já enfrentei muitas batalhas na vida. Fui abandonado longe da minha antiga casa e precisei sobreviver nas ruas, cercado de perigos. Me alimentei de restos encontrados em lixeiras, me envolvi em brigas com outros cães e, infelizmente, apanhei de pessoas que não queriam a minha presença. Foram dias e noites difíceis, onde cada momento era uma luta para continuar. Sou um cão de porte grande e muito forte. Mesmo quando estou apenas brincando, meu tamanho e energia podem parecer um pouco brutos, por isso preciso de alguém que saiba lidar com o meu jeitão e que esteja disposto a me orientar com paciência e firmeza, mas também com muito carinho. Apesar de tudo, eu continuo acreditando nas pessoas. Adoro passear e caminho muito bem ao lado do meu guia, curtindo cada momento de liberdade de forma segura. O que mais preciso agora é simples: um lar com amor, paciência e dedicação. Um lugar onde eu possa me sentir seguro, protegido e, finalmente, em paz. ⚠️Não sou sociável com outros animais e ainda estou muito traumatizado!⚠️'),
    ('Jiló', 'Cachorro', 'Macho', 'adulto', 'G', 1, '2021-01-01', 'IMG_0491.JPEG', 'Oi pessoal, eu sou o Jiló. 🐶
Sou um verdadeiro guerreiro! Se estou aqui hoje, é porque lutei muito. Minhas cicatrizes mostram o quanto já sofri. Passei por duas brigas graves com outros cães que quase me custaram a vida, deixando marcas por dentro e por fora. Levei tempo para me recuperar e, aos poucos, me tornei um cãozinho mais sociável. Ainda carrego muito medo e traumas, mas aprendi a confiar. Desde que cheguei à APAD, poucas pessoas se interessaram por mim, e eu entendo... Não me encaixo nos padrões de "cãozinho dos sonhos". Mas as tias da APAD dizem que o mais importante está dentro de mim: todo o amor e carinho que eu ainda tenho para dar. E sei que um dia, vou encontrar alguém que enxergue isso e que o dia mais feliz da minha vida vai chegar. 💖'),
    ('Ruth', 'Cachorro', 'Fêmea', 'adulto', 'M', 1, '2025-10-01', 'IMG_0492.JPEG', 'Olá pessoal, eu sou a Ruth! 🐶
Fui encontrada sozinha na serra do IFC, em busca de um cantinho seguro para chamar de meu. 💔 Apesar do meu jeitinho mais reservado e de não me dar muito bem com outros animais, sou extremamente leal e carinhosa com quem conquista minha confiança. 💕 Só preciso de uma chance e de uma família disposta a me oferecer o amor e o cuidado que sempre mereci. 🏡'),
    ('Sandy', 'Cachorro', 'Fêmea', 'adulto', 'G', 1, '2021-09-01', 'IMG_0493.JPEG', 'Olá pessoal, eu sou a Sandy! 🐶
Sou uma cadelinha estopinha muito querida e fui resgatada ainda filhote com meu irmão Junior. Faz muito tempo que estamos procurando uma família que nos queira adotar e dar todo o amor que merecemos. Sabemos que, talvez, nossa aparência não agrade a todos, mas só temos um desejo: ser amados. Temos muito carinho e alegria para compartilhar e, acima de tudo, queremos fazer parte de uma família que nos acolha com amor e cuidado. 🥰 Se você pode nos dar essa chance de viver num lar cheio de afeto, prometemos que vamos retribuir com toda nossa lealdade e companheirismo! Nos ajude a realizar o nosso maior sonho: encontrar uma família para chamar de nossa ❤️'),
    ('Balu', 'Cachorro', 'Fêmea', 'adulto', 'M/G', 1, '2025-07-01', 'IMG_0494.JPEG', 'Oi, eu sou a Balu !! 🐶
Quando fui resgatada, estava grávida e muito assustada. Mesmo com todo o medo e as incertezas, fui uma mãezona: dei à luz 7 lindos bebês e cuidei de cada um deles com todo o amor que existia em mim. Agora que meus filhotes ja foram todos adotados e seguindo seus próprios caminhos, chegou a minha vez de ser cuidada. Eu também mereço um lar onde possa ser amada, sentir segurança e viver com dignidade. Tenho muito amor para dar e estou pronta para recomeçar. Sou um pouco desconfiada e ainda não me dou bem com outros animais, posso até avançar se me sinto ameaçada. Por isso, preciso de um lar tranquilo, paciente e seguro até que eu me adapte melhor! Meu sonho é encontrar alguém especial que me aceite como sou e me dê a vida feliz que sempre mereci.❤️🤍');
