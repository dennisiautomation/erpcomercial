<?php

namespace App\Services\LojaOnline\Exclusivos;

use App\Models\LojaOnline;
use App\Services\LojaOnline\LojaContexto;
use App\Services\LojaOnline\LojasFisicas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Modelo EXCLUSIVO da STILO VINTE por Jamily Sousa (02/12/2026) — não aparece para
 * nenhuma outra loja (ver ModelosLoja::exclusivos / paraLoja).
 *
 * Onde vive: a definição (tema + página inicial) mora aqui; o visual próprio em
 * resources/views/loja/modelos/stilovinte.blade.php (só carrega com este modelo);
 * logo, monograma e imagens de partida em resources/loja-modelos/stilovinte/, COPIADOS
 * para a pasta da loja (loja-online/{empresa}/stilovinte-*) na instalação, para o
 * editor poder trocá-los como qualquer outra imagem.
 *
 * A REGRA das lojas físicas (quais aparecem, retirada em cada uma, mapa) não é do
 * modelo: é da loja, em LojasFisicas / Loja online → Lojas físicas. O modelo só traz
 * o bloco que desenha o mapa e, ao ser aplicado, liga a retirada nas lojas que vendem
 * — e só se a loja ainda não decidiu.
 *
 * A capa não usa foto: é o rosa e o dourado do logo, com o monograma SV. As fotos de
 * produto de exemplo (banco de imagens livre) só aparecem na PRÉVIA, enquanto nenhum
 * produto real estiver marcado.
 */
class StiloVinte
{
    public const CHAVE = 'stilovinte';

    private const ARQUIVOS = [
        'logo.png', 'logo-dourada.png', 'logo-vinho.png', 'marca.png', 'marca.svg', 'favicon.png', 'compartilhar.jpg',
        'ex-1.jpg', 'ex-2.jpg', 'ex-3.jpg', 'ex-4.jpg', 'ex-5.jpg', 'ex-6.jpg', 'ex-7.jpg', 'ex-8.jpg',
    ];

    /** Produtos de exemplo da prévia: [nome, categoria, preço, preço normal (0 = sem promoção), foto]. */
    private const EXEMPLOS = [
        ['Vestido midi de babados', 'Vestidos', 88.00, 0, 'ex-1.jpg'],
        ['Vestido poá com fenda', 'Vestidos', 77.00, 99.00, 'ex-2.jpg'],
        ['Vestido curto ombro a ombro', 'Vestidos', 66.00, 0, 'ex-3.jpg'],
        ['Chemise jeans com botões', 'Vestidos', 88.00, 0, 'ex-4.jpg'],
        ['Macaquinho de alça', 'Macacões', 55.00, 0, 'ex-5.jpg'],
        ['Calça jogger', 'Calças', 55.00, 77.00, 'ex-6.jpg'],
        ['Vestido longo vermelho', 'Vestidos', 110.00, 0, 'ex-7.jpg'],
        ['Camisa branca com laço', 'Blusas', 44.00, 0, 'ex-8.jpg'],
    ];

    public static function modelo(): array
    {
        return [
            'nome' => 'Stilo Vinte',
            'ramo' => 'Moda feminina',
            'descricao' => 'Feito para a Stilo Vinte: o rosa e o dourado do logo, o traço inclinado do SV e as lojas no mapa, com retirada em cada uma.',
            'classe' => self::class,
            'fontes' => ['bodonistilo', 'montserrat'],
            'tema' => self::tema(),
            // 03/12/2026: duas versões do TOPO da página (cabeçalho + capa); a loja escolhe no editor, sem perder a página montada.
            'opcoes_tema' => ['topo' => [
                'rosa' => 'Versão 1: topo rosa e capa com o SV dourado',
                'vinho' => 'Versão 2: topo claro e capa vinho, texto no centro',
            ]],
            'rotulos_tema' => ['topo' => 'Topo da página'],
            'blocos' => self::montarBlocos(),
            'tipos' => [
                'lojas_mapa' => [
                    'nome' => 'Nossas lojas com mapa', 'icone' => 'geo-alt',
                    'descricao' => 'As lojas físicas no mapa, com endereço, horário, WhatsApp e onde dá para retirar (vem de Loja online → Lojas físicas)',
                    'campos' => [['titulo', 'Título', 'texto'], ['texto', 'Texto de apoio', 'texto']],
                    'inicial' => ['titulo' => 'Nossas lojas', 'texto' => 'Compre pelo site e retire na loja mais perto de você.'],
                ],
            ],
        ];
    }

    public static function tema(): array
    {
        return [
            'movimento' => 'completo', 'faixa' => 'correndo', 'logo' => '', 'topo' => 'rosa',
            'cor_primaria' => '#5a1428', 'cor_fundo' => '#fffafb', 'cor_superficie' => '#fbe9ef', 'cor_texto' => '#3a0f1c',
            'cor_cabecalho' => '#eb9bb8', 'cor_cabecalho_texto' => '#3a0f1c',
            'cor_rodape' => '#4a1021', 'cor_rodape_texto' => '#f4dfae', 'cor_destaque' => '#b3123f',
            'fonte_titulo' => 'bodonistilo', 'fonte_texto' => 'montserrat',
            'raio' => '6', 'botao' => 'reto', 'cartao' => 'limpo', 'cabecalho' => 'centralizado',
            'titulos' => 'normal', 'preco' => 'simples', 'foto' => 'retrato',
        ];
    }

    /** Página inicial da loja, com os arquivos do modelo já na pasta dela. */
    public static function blocos(LojaOnline $loja): array
    {
        self::copiarArquivos($loja);

        return self::montarBlocos();
    }

    /**
     * Aplica o modelo na loja: modelo, logo, página inicial publicada e as opções
     * que ainda estão em branco (nada que a loja já escreveu é sobrescrito).
     */
    public static function instalar(LojaOnline $loja): void
    {
        $blocos = \App\Services\LojaOnline\ModelosLoja::blocos(self::CHAVE, $loja);
        $empresa = $loja->empresa;
        $tel = preg_replace('/\D/', '', (string) ($empresa?->telefone ?: ($loja->unidade?->telefone ?? '')));
        $whats = strlen($tel) === 11 ? sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 5), substr($tel, 7))
            : (strlen($tel) === 10 ? sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 4), substr($tel, 6)) : '');

        $sugestoes = [
            'whatsapp' => $whats,
            'whatsapp_mensagem' => 'Oi, Stilo Vinte! Vim pela loja online.',
            'instagram' => 'lojastilovinte',
            'texto_rodape' => 'Moda, amor e preço. Stilo Vinte por Jamily Sousa.',
            'seo_titulo' => 'Stilo Vinte — moda feminina por Jamily Sousa',
            'descricao_busca' => 'Vestidos, conjuntos, blusas e bodies da Stilo Vinte. Compre pelo site e retire em uma das nossas lojas.',
            'favicon' => self::caminho($loja, 'favicon.png'),
            'imagem_compartilhar' => self::caminho($loja, 'compartilhar.jpg'),
        ];
        $config = $loja->config ?? [];
        foreach ($sugestoes as $k => $v) {
            if (blank($config[$k] ?? null) && filled($v)) {
                $config[$k] = $v;
            }
        }

        // Lojas físicas: só entra quando a loja ainda não decidiu (chave ausente). Todas aparecem;
        // retirada ligada nas que têm estoque de venda — a lojista confere nomes, horários e o mapa na tela dela.
        if (! array_key_exists(LojasFisicas::CHAVE, $config)) {
            $config[LojasFisicas::CHAVE] = LojasFisicas::todas($loja)
                ->map(fn (array $u) => ['mostrar' => true, 'nome' => '', 'retirada' => LojasFisicas::estoqueId($loja, $u['id']) !== null, 'horario' => '', 'lat' => null, 'lng' => null])
                ->all();
        }

        $loja->update([
            'modelo' => self::CHAVE,
            'tema' => ['logo' => self::caminho($loja, 'logo-dourada.png')],
            'blocos' => $blocos,
            'rascunho' => null,
            'config' => $config,
        ]);
    }

    /** Cartões de exemplo (mesmo formato de CatalogoLoja::paraVitrine): só na prévia, sem carrinho. */
    public static function exemplos(LojaOnline $loja, int $quantos = 8): Collection
    {
        self::copiarArquivos($loja);

        return collect(self::EXEMPLOS)->take($quantos)->map(fn (array $e, int $i) => [
            'id' => -($i + 1), 'nome' => $e[0], 'grade' => true, 'a_partir' => false, 'nota' => null, 'avaliacoes' => 0,
            'caminho' => 'produtos', 'foto' => LojaContexto::arquivo(self::caminho($loja, $e[4])), 'foto2' => null,
            'novo' => $i < 3 && $e[3] == 0, 'frete_gratis' => false, 'parcelas' => null, 'codigo' => 'EXEMPLO',
            'categoria' => $e[1], 'destaque' => false, 'saldo' => 0, 'disponivel' => true, 'exemplo' => true,
            'preco' => $e[2], 'normal' => $e[3] ?: $e[2], 'promocao' => $e[3] > 0,
        ]);
    }

    /** Endereço público de um arquivo do modelo na pasta da loja (o visual usa o monograma). */
    public static function arquivo(LojaOnline $loja, string $arquivo): ?string
    {
        // arquivo do modelo que entrou depois da instalação (ex.: logo-vinho.png) chega aqui sozinho
        $destino = self::caminho($loja, $arquivo);
        $origem = resource_path('loja-modelos/stilovinte/' . $arquivo);
        if (in_array($arquivo, self::ARQUIVOS, true) && is_file($origem) && ! Storage::disk('public')->exists($destino)) {
            Storage::disk('public')->put($destino, file_get_contents($origem));
        }

        return LojaContexto::arquivo($destino);
    }

    /** O logo que está no tema ainda é o dourado do modelo? (a versão 2 do topo troca pelo vinho; logo enviado pela loja fica como está) */
    public static function logoDoModelo(?string $logo): bool
    {
        return $logo !== null && str_ends_with($logo, '/stilovinte-logo-dourada.png');
    }

    /* ---------------------------------------------------------------- */

    private static function montarBlocos(): array
    {
        $slide = fn (string $titulo, string $texto, string $botao, string $link) => [
            'imagem' => '', 'titulo' => $titulo, 'texto' => $texto, 'botao_texto' => $botao, 'botao_link' => $link, 'tom' => 'escuro', 'lado' => 'esquerda',
        ];
        $vitrine = fn (string $titulo, string $origem, string $formato) => ['tipo' => 'vitrine', 'titulo' => $titulo, 'origem' => $origem,
            'categoria_id' => null, 'quantidade' => 8, 'colunas' => 4, 'formato' => $formato];

        return [
            ['tipo' => 'faixa', 'texto' => 'Oi, Stilovers · Moda, amor e preço · Compre pelo site e retire na loja'],
            ['tipo' => 'carrossel', 'altura' => 'alta', 'lista' => [
                $slide('Moda, amor e preço', 'As novidades da Stilo Vinte, agora também pelo site.', 'Ver as novidades', 'produtos?ordem=novos'),
                $slide('Compre no site, retire na loja', 'Você escolhe a unidade mais perto e a gente separa as suas peças.', 'Começar a escolher', 'produtos'),
                $slide('O vestido da ocasião', 'Do dia a dia à festa. Na dúvida, chame a gente no WhatsApp.', 'Ver vestidos', 'produtos?q=vestido'),
            ]],
            ['tipo' => 'beneficios', 'itens' => [
                ['icone' => 'bag-check', 'titulo' => 'Retire na loja', 'texto' => 'Sem frete, na unidade que você escolher'],
                ['icone' => 'box-seam', 'titulo' => 'Estoque de verdade', 'texto' => 'O site mostra o que tem na loja agora'],
                ['icone' => 'whatsapp', 'titulo' => 'Atendimento no WhatsApp', 'texto' => 'Tire as dúvidas antes de comprar'],
            ]],
            $vitrine('Lançamentos', 'novidades', 'carrossel'),
            ['tipo' => 'categorias', 'titulo' => 'Compre por categoria', 'estilo' => 'circulos'],
            $vitrine('Queridinhas das Stilovers', 'destaques', 'grade'),
            ['tipo' => 'lojas_mapa', 'titulo' => 'Nossas lojas', 'texto' => 'Compre pelo site e retire na loja mais perto de você, ou passe para provar.'],
            ['tipo' => 'faq', 'titulo' => 'Como funciona', 'lista' => [
                ['nome' => 'Como retiro na loja?', 'texto' => 'Ao fechar o pedido, escolha "Retirar na loja" e a unidade. Só aparecem as lojas que têm todas as peças do seu pedido. A loja avisa quando estiver separado.'],
                ['nome' => 'O estoque do site é o mesmo da loja?', 'texto' => 'É. O site lê o estoque das lojas na hora, então o que aparece disponível está lá.'],
                ['nome' => 'Tenho uma dúvida sobre a peça. Com quem falo?', 'texto' => 'Chame no WhatsApp pelo botão da página do produto: uma vendedora responde.'],
            ]],
            ['tipo' => 'redes', 'titulo' => 'Acompanhe a Stilo Vinte', 'texto' => 'Novidade todo dia no Instagram.'],
            ['tipo' => 'newsletter', 'titulo' => 'Novidades primeiro para as Stilovers', 'texto' => 'Lançamentos e promoções no seu e-mail.', 'botao_texto' => 'Quero receber'],
        ];
    }

    private static function caminho(LojaOnline $loja, string $arquivo): string
    {
        return 'loja-online/' . (int) $loja->empresa_id . '/stilovinte-' . $arquivo;
    }

    /** Copia os arquivos de partida para a pasta da loja (só o que ainda não está lá). */
    private static function copiarArquivos(LojaOnline $loja): void
    {
        $disco = Storage::disk('public');
        foreach (self::ARQUIVOS as $a) {
            $destino = self::caminho($loja, $a);
            $origem = resource_path('loja-modelos/stilovinte/' . $a);
            if (! $disco->exists($destino) && is_file($origem)) {
                $disco->put($destino, file_get_contents($origem));
            }
        }
    }
}
