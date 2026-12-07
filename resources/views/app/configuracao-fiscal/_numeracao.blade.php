{{--
    Série e próximo número que VALEM na Focus (07/12/2026) — ver App\Services\FocusNFe\NumeracaoFocus.
    Recebe: $tipo ('nfe'|'nfce'), $rotulo ('NF-e'|'NFC-e'), $parte ('campo'|'nota'),
            $numeracaoFocus (null = a tela não conseguiu ler a Focus), $config, $lojasMesmoCnpj.
    'campo' = a coluna "Próxima nota (nº)" + os valores lidos (hidden), dentro da linha da série.
    'nota'  = a explicação embaixo da linha.
--}}
@php
    $lido = $numeracaoFocus[$tipo] ?? null;
    $temLeitura = $lido && $lido['serie'] !== null;
    $serieLocal = $config->{'serie_' . $tipo};
    $difere = $temLeitura && (string) $serieLocal !== '' && (int) $serieLocal !== (int) $lido['serie'];
@endphp

@if($parte === 'campo')
    @if($temLeitura)
        <div class="{{ $coluna ?? 'col-md-4' }}">
            <label for="campo-proximo_numero_{{ $tipo }}" class="form-label fw-semibold">Próxima nota (nº)</label>
            <input id="campo-proximo_numero_{{ $tipo }}" type="text" inputmode="numeric" autocomplete="off"
                   name="proximo_numero_{{ $tipo }}"
                   class="form-control @error('proximo_numero_' . $tipo) is-invalid @enderror"
                   value="{{ old('proximo_numero_' . $tipo, $lido['proximo']) }}"
                   data-numeracao-proximo="{{ $tipo }}" data-lido="{{ $lido['proximo'] }}">
            @error('proximo_numero_' . $tipo)<div class="invalid-feedback">{{ $message }}</div>@enderror
            <input type="hidden" name="serie_{{ $tipo }}_lida" value="{{ $lido['serie'] }}">
            <input type="hidden" name="proximo_numero_{{ $tipo }}_lido" value="{{ $lido['proximo'] }}">
        </div>
    @endif
@else
    @if($temLeitura)
        <div class="alert {{ $difere ? 'alert-warning' : 'alert-light border' }} small mt-3 mb-0" data-numeracao-nota="{{ $tipo }}">
            <strong>Valendo na SEFAZ agora ({{ $numeracaoFocus['ambiente'] === 'producao' ? 'produção' : 'homologação' }}):</strong>
            {{ $rotulo }} série {{ $lido['serie'] }}, próxima nota nº {{ $lido['proximo'] ?? '—' }}.
            @if($difere)
                Neste cadastro estava gravada a série {{ $serieLocal }}, mas ela não tinha sido enviada: a que vale é a {{ $lido['serie'] }}.
            @endif
            <br>
            Ao salvar, a série e o número destes campos passam a valer
            @if(($lojasMesmoCnpj ?? collect())->isNotEmpty())
                para esta loja e para {{ $lojasMesmoCnpj->implode(', ') }} (mesmo CNPJ, mesma sequência de notas).
            @else
                para esta loja.
            @endif
            Série nova começa no nº 1; se a série já foi usada em outro sistema, informe o último número emitido + 1.
        </div>
    @elseif(($modoRevenda ?? false) && $config->focus_empresa_id)
        <small class="text-muted d-block mt-2">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Não foi possível ler agora a série que está valendo na SEFAZ. Se você salvar, a série daqui fica só neste cadastro — abra a tela de novo para alterá-la de verdade.
        </small>
    @endif

    @once
        <script>
            // Trocou a série? Série nova começa no nº 1 (a pessoa pode digitar outro número).
            // Voltou para a série que já valia? O número volta ao que a Focus tinha.
            document.addEventListener('DOMContentLoaded', function () {
                ['nfe', 'nfce'].forEach(function (tipo) {
                    var serie = document.getElementById('campo-serie_' + tipo);
                    var proximo = document.querySelector('[data-numeracao-proximo="' + tipo + '"]');
                    var lida = document.querySelector('input[name="serie_' + tipo + '_lida"]');
                    if (!serie || !proximo || !lida) return;
                    var mexeu = false;
                    proximo.addEventListener('input', function () { mexeu = true; });
                    serie.addEventListener('input', function () {
                        if (mexeu) return;
                        var igual = parseInt(serie.value, 10) === parseInt(lida.value, 10);
                        proximo.value = igual ? proximo.dataset.lido : '1';
                    });
                });
            });
        </script>
    @endonce
@endif
