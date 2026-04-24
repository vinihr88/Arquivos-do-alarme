# Sistema de Reserva de Salas (SENAI)

## Requisitos

- PHP 8+
- MySQL/MariaDB
- (Opcional) Docker / Docker Compose

## Como rodar

- **1) Criar o banco e tabelas**
  - Abra seu MySQL (ex.: Workbench/phpMyAdmin) e execute o arquivo `setup_database.sql`.
  - Ele cria o banco `senai`, as tabelas e insere usuários/salas de teste.
  - Se você já tinha importado antes, **importe novamente** para criar as tabelas novas (`aluno` e `aulas`).

- **Opção alternativa (mais fácil): subir o MySQL com Docker**

```bash
docker compose up -d
```

- **2) Ajustar conexão com o banco (se necessário)**
  - O `config.php` aceita variáveis de ambiente:
    - `DB_HOST` (padrão: `127.0.0.1`)
    - `DB_PORT` (padrão: `3306`)
    - `DB_NAME` (padrão: `senai`)
    - `DB_USER` (padrão: `root`)
    - `DB_PASS` (padrão: vazio)
    - `DB_SOCKET` (opcional)

- **3) Subir o servidor PHP**
  - No terminal, dentro desta pasta do projeto:

```bash
php -S localhost:8000
```

- **4) Acessar no navegador**
  - Abra `http://localhost:8000/login.php`

## Logins de teste (criadas pelo SQL)

- **Administrador**
  - **ID**: `1000`
  - **Nome**: `Admin Master`
  - **Tipo**: `Administrador`
  - **Senha**: `1234`

- **Professor**
  - **ID**: `2000`
  - **Nome**: `Professor João`
  - **Tipo**: `Professor`
  - **Senha**: `abcd`

- **Professor**
  - **ID**: `2001`
  - **Nome**: `Professor Bahia`
  - **Tipo**: `Professor`
  - **Senha**: `1234`

- **Aluno**
  - **ID**: `3000`
  - **Nome**: `Aluno Pedro`
  - **Tipo**: `Aluno`
  - **Senha**: `1234`

- **Aluno**
  - **ID**: `3001`
  - **Nome**: `Aluno Ana`
  - **Tipo**: `Aluno`
  - **Senha**: `abcd`

## Fluxo novo (Aulas)

- **Professor**: no painel dele, pode ir em **Minhas Aulas** / **Adicionar Aula** para cadastrar:
  - data, horário, sala (bloco/sala) e descrição (ex.: “Aula de Redes - Turma A”).
- **Aluno**: tem o **Painel do Aluno** para ver:
  - **Aulas de Hoje**
  - **Buscar** por data e/ou por professor

