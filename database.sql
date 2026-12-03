CREATE DATABASE IF NOT EXISTS `Alunos`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `Alunos`;

CREATE TABLE IF NOT EXISTS `alunos` (
    `id_alunos` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(120) NOT NULL,
    `idade` INT UNSIGNED NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `cidade` VARCHAR(120) NOT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_alunos`),
    UNIQUE KEY `uk_alunos_email` (`email`),
    KEY `idx_alunos_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `professores` (
    `id_professores` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(120) NOT NULL,
    `disciplina` VARCHAR(100) NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_professores`),
    UNIQUE KEY `uk_professores_email` (`email`),
    KEY `idx_professores_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
