# Versa Bot para Laravel

Dispare templates, inicie conversas e consulte resultados do Versa Bot sem montar requisição na mão.

Requer PHP 8.2+ e Laravel 9.21 ou mais novo (9, 10, 11 ou 12).

## Configurar

```dotenv
VERSABOT_URL=https://seu-host/api/v1
VERSABOT_TOKEN=token-de-servico
```

O token é criado no painel do Versa Bot, em **Tokens de serviço**. Escopos usados:

| Escopo | Para quê |
|---|---|
| `flows:read` | listar templates e fluxos |
| `conversations:start` | disparar template e iniciar conversa |
| `conversations:read` | consultar disparos e conversas |

O endereço precisa ser `https`; `http` só é aceito na máquina local.

### Um token por município (ou por cliente)

```php
$bot = VersaBot::comToken($municipio->botwhatsapp_token);
$bot->templates()->listar(canal: $municipio->botwhatsapp_canal_id);
```

`comToken` devolve um cliente novo e não altera o padrão, então é seguro em filas com vários municípios.

### Conferir a configuração

```bash
php artisan versabot:verificar --canal=1
```

Confere o endereço e o token e lista os templates do canal. Não envia nada.

## Usar

```php
use Versa\VersaBot\Facades\VersaBot;

$simulacao = VersaBot::templates()->simular(4, canal: 1, telefone: '5533999999999', nome: 'Maria',
    variaveis: ['agendamento.data' => '20/07']);
$simulacao->texto;

$envio = VersaBot::templates()->disparar(4,
    chave: 'consulta-8842-lembrete',
    canal: 1,
    telefone: '5533999999999',
    nome: 'Maria',
    variaveis: ['agendamento.data' => '20/07'],
    referencia: 'consulta-8842',
);
$envio->id;

$conversa = VersaBot::conversas()->iniciar(12,
    chave: 'marcacao-4521-agendado',
    canal: 1,
    telefone: '5533999999999',
    nome: 'Maria',
    variaveis: ['agendamento.id' => 889],
);
```

- **`chave`** identifica o envio (até 200 caracteres). Repetir a mesma chave com os mesmos dados devolve o envio original e **não manda a mensagem de novo**. Monte a chave com algo do seu sistema; não use valor aleatório, senão uma nova tentativa vira outro envio.
- **`simular`** valida tudo e não envia nada.
- `contato.nome` e `contato.telefone` não vão em `variaveis`: use `nome` e `telefone`.
- `iniciar` recusa se o contato já está em conversa. Para substituir a conversa em andamento, passe `substituirAtiva: true`.

### Consultar

```php
VersaBot::templates()->listar(canal: 1);
VersaBot::templates()->buscar(4, canal: 1)->variaveis();
VersaBot::fluxos()->listar(canal: 1);
VersaBot::fluxos()->variaveis(12);
VersaBot::disparos()->listar(status: 'FAILED');
VersaBot::disparos()->mensagens(311);
VersaBot::conversas()->listar(referencia: 'consulta-8842');
VersaBot::conversas()->buscar(9)->escolhas;
VersaBot::verificarServidor();
```

As listas paginadas podem ser percorridas com `foreach` e têm `total` e `temMais()`. `verificarServidor` só diz se o servidor responde; para conferir o token, liste os fluxos.

## Quando dá errado

| Exceção | Significa | O que fazer |
|---|---|---|
| `FalhaTemporaria` | rede, servidor fora, limite de envios, canal desconectado | tentar de novo, com a **mesma chave** |
| `RequisicaoRecusada` | token, canal, variável ou contato que não aceita mensagem | corrigir; repetir não resolve |

As duas trazem `status`, `codigo`, `detalhes` e a mensagem em português. Falhas rápidas já são repetidas até 3 vezes (`VERSABOT_TENTATIVAS`); as demoradas vão direto para a sua fila:

```php
public function handle(): void
{
    try {
        VersaBot::comToken($this->token())->templates()->disparar(/* ... */);
    } catch (FalhaTemporaria $falha) {
        $this->release($falha->esperarSegundos ?? 60);
    } catch (RequisicaoRecusada $recusa) {
        if ($recusa->jaEnviado()) {
            return;
        }
        $this->fail($recusa);
    }
}
```

`RequisicaoRecusada` ajuda a explicar o motivo: `variaveisFaltando()`, `variaveisSobrando()`, `variaveisInvalidas()`, `tokenInvalido()`, `jaEnviado()`, `contatoEmConversa()` (já está numa conversa ativa) e `contatoNaoRecebe()` (pediu para não receber ou não respondeu aos últimos envios).

## Testar o seu sistema

`VersaBot::fake()` troca o cliente por um falso: nada sai para a rede e você confere o que seria enviado.

```php
$bot = VersaBot::fake();

$this->post('/marcacoes/8842/agendar');

$bot->assertTemplateDisparado(4, fn (EnvioFeito $envio) => $envio->telefone === '5533999999999');
$bot->assertQuantidadeDeEnvios(1);
```

| Método | Para quê |
|---|---|
| `assertTemplateDisparado`, `assertConversaIniciada` | conferir o envio, com condição opcional |
| `assertQuantidadeDeEnvios`, `assertNadaEnviado` | contar envios; repetir a mesma chave conta uma vez |
| `recusarEnvios('contact_opted_out', 409)` | simular uma recusa definitiva |
| `falharEnvios()`, `aceitarEnvios()` | simular o bot fora do ar e a volta |
| `aoConsultar('flows', ['items' => [...]])` | definir a resposta de uma consulta, no formato da API |

Chame `fake()` antes de o seu código receber o cliente. Classes em `Versa\VersaBot\Testes`.

## O que ainda não faz

Avisar o seu sistema quando o contato responde. Hoje isso é feito pelo nó **Chamar API** dentro do fluxo.

## Desenvolver o pacote

```bash
composer install
composer test
```
