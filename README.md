# API de Arruamentos e Códigos Postais de Portugal

API em PHP para consultar arruamentos através de um código postal português. Os dados são obtidos a partir dos ficheiros de códigos postais disponibilizados pelos CTT e armazenados numa base de dados MySQL.

## Requisitos

- Um servidor LAMP: Linux, Apache, MySQL e PHP;
- PHP com a extensão `pdo_mysql` ativa;
- MySQL 8 ou compatível;
- Uma conta nos CTT para obter os ficheiros oficiais de códigos postais.

## Obter os dados dos CTT

1. Crie uma conta nos CTT e inicie sessão.
2. Aceda à página de download dos ficheiros:

   <https://appserver2.ctt.pt/feapl_2/app/restricted/postalCodeSearch/postalCodeDownloadFiles.jspx>

3. Baixe os ficheiros disponibilizados pelos CTT em formato ZIP, incluindo `todos_cp.zip`.
4. Extraia os ZIP e coloque os ficheiros de texto resultantes na raiz deste projeto:

   - `distritos.txt`
   - `concelhos.txt`
   - `todos_cp.txt`

Os ficheiros devem manter o formato e a codificação fornecidos pelos CTT. O script de importação em `schema.sql` utiliza os ficheiros `.txt` extraídos, espera campos separados por `;` e linhas terminadas por `CRLF`.

## Instalação num servidor LAMP

### 1. Separar a API dos ficheiros da base de dados

Não é necessário, nem recomendado, colocar o `schema.sql`, os dumps SQL ou os ficheiros dos CTT no diretório público do Apache. Organize o deploy, por exemplo, desta forma:

```text
/home/user/
    └── database/
        ├── schema.sql
        ├── arruamentos_pt.sql
        ├── distritos.txt
        ├── concelhos.txt
        └── todos_cp.txt
    └── public_html/
        └── cp.php
```

A pasta `database/` deve ficar fora do `DocumentRoot` do Apache. A pasta `public_html/` ou `www/` representa o diretório público; neste exemplo é `/home/user/public_html/`. Apenas o `cp.php` precisa de estar acessível através do Apache.

Garanta que o Apache e o MySQL estão instalados, em execução e configurados para servir ficheiros PHP. Os caminhos podem variar consoante a configuração do servidor.

### 2. Criar e preencher a base de dados

Abra o phpMyAdmin ou o cliente MySQL e execute o conteúdo de `database/schema.sql`. Execute a importação a partir da pasta `database/`, porque o script procura os ficheiros `.txt` pelo nome.

O ficheiro cria a base de dados `arruamentos_pt`, as tabelas necessárias e importa os três ficheiros de texto. Se o MySQL bloquear `LOAD DATA LOCAL INFILE`, ative esta opção no cliente MySQL e no servidor, ou importe os ficheiros através do phpMyAdmin.

Também está disponível o dump `arruamentos_pt.sql`, que pode ser usado quando já contém os dados pretendidos. Nesse caso, importe o dump em vez de executar a secção de importação do `schema.sql`.

### 3. Configurar a ligação à base de dados

Por defeito, `cp.php` usa:

```php
$dbHost = '127.0.0.1';
$dbName = 'arruamentos_pt';
$dbUser = 'root';
$dbPass = '';
```

Altere estes valores no ficheiro `cp.php` se a instalação MySQL utilizar credenciais diferentes. Em produção, não utilize o utilizador `root`; crie um utilizador MySQL com permissões apenas para esta base de dados.

## Utilização da API

Com o Apache em execução e o `cp.php` dentro do diretório público, o endpoint fica disponível em:

```text
http://exemplo.pt/cp.php
```

O código postal pode ser enviado como `codigo_postal` ou `cp`, com ou sem hífen. A API aceita `GET`, `POST` com formulário e `POST` com JSON.

### GET

```bash
curl "http://exemplo.pt/cp.php?codigo_postal=4410-078"
```

Também é possível usar o nome curto:

```bash
curl "http://exemplo.pt/cp.php?cp=4410078"
```

### POST com JSON

```bash
curl -X POST "http://exemplo.pt/cp.php" ^
  -H "Content-Type: application/json" ^
  -d "{\"codigo_postal\":\"4410-078\"}"
```

### Exemplo de resposta

```json
[
  {
    "ID": 1,
    "CodigoPostal": "4410-078",
    "Morada": "Rua Exemplo",
    "Localidade": "Localidade Exemplo",
    "Freguesia": "Localidade Exemplo",
    "Concelho": "Vila Nova de Gaia",
    "CodigoDistrito": 13,
    "Distrito": "Porto"
  }
]
```

Um código postal pode devolver várias moradas. As moradas repetidas são removidas antes de a resposta ser enviada.

## Formato dos pedidos e respostas

| Situação | Código HTTP | Resposta |
| --- | ---: | --- |
| Consulta válida | `200` | Lista JSON de moradas |
| Código postal inválido | `400` | `{"erro":"Código postal invalido..."}` |
| Código postal inexistente | `404` | `{"erro":"Código postal não encontrado."}` |
| Erro de ligação ou consulta à base de dados | `500` | `{"erro":"Erro de base de dados."}` |

O valor enviado deve conter exatamente 7 algarismos, por exemplo `4410078` ou `4410-078`.

## Configuração CORS

No início de `cp.php`, a variável `$verify_origin` controla a validação das origens:

```php
$verify_origin = false;
```

Para restringir o acesso a um frontend específico:

1. Coloque a origem em `$allowed_origins`, por exemplo `https://www.exemplo.pt`.
2. Mude `$verify_origin` para `true`.
3. Teste os pedidos `OPTIONS` e os pedidos normais a partir do frontend.

Em produção, mantenha apenas as origens autorizadas e utilize HTTPS.

## Estrutura principal

```text
cp.php             Endpoint da API
schema.sql         Estrutura MySQL e importação dos dados
arruamentos_pt.sql Dump SQL opcional
distritos.txt      Dados dos distritos obtidos dos CTT
concelhos.txt      Dados dos concelhos obtidos dos CTT
todos_cp.txt       Dados dos códigos postais obtidos dos CTT
```

No servidor, coloque os ficheiros `schema.sql`, `arruamentos_pt.sql` e os dados dos CTT dentro de `database/`. Coloque apenas `cp.php` dentro de `public_html/`, `www/` ou do diretório público equivalente.

## Notas

- A API não fornece os dados dos CTT automaticamente: é necessário criar conta, descarregar os ficheiros e atualizá-los manualmente quando necessário.
- Faça cópias de segurança da base de dados antes de executar novamente o `schema.sql`, porque o script limpa as tabelas antes de importar os dados.
- Não exponha mensagens detalhadas de exceções da base de dados num ambiente de produção.