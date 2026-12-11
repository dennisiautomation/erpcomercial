<?php

/*
| Porta Gersen — login único (11/12/2026).
|
| O Gersen (app.gersen.com.br) vira a tela de entrada: o SERVIDOR dele pergunta
| ao ERP se e-mail e senha conferem e depois manda o navegador para cá com um
| bilhete de uso único. O ERP entra com a própria pessoa e mostra a marca Gersen.
|
| SEM O SEGREDO A PORTA NÃO EXISTE: as três rotas respondem 404 e nenhuma tela
| muda. Quem abre o ERP direto vê tudo como sempre, com ou sem o segredo.
| Ver docs.md, seção "Porta Gersen (login único)".
*/

return [
    // Segredo combinado com o Gersen (cabeçalho X-Porta-Secret). Vazio = desligado.
    'secret' => trim((string) env('PORTA_GERSEN_SECRET', '')),

    // Endereço público do Gersen, sem barra no fim (ex.: https://app.gersen.com.br).
    'url' => rtrim(trim((string) env('PORTA_GERSEN_URL', '')), '/'),
];
