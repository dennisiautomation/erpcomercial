{{-- NF-e de devolução de compra de uma devolução (30/11/2026) — App\Services\EntradaNFe\NotaDevolucaoCompra --}}
@php
    $nota = $dev->notaFiscal;
    $previa = $previas[$dev->id] ?? null;
    $aberto = $abrirNota === $dev->id || (old('dev_nota') == $dev->id);
@endphp
<div id="nota-dev-{{ $dev->id }}" class="mt-2">
    @if($nota)
        @php $st = $nota->status->value; @endphp
        <div @class([
            'rounded px-2 py-1 mb-1',
            'bg-success-subtle' => $st === 'autorizada',
            'bg-warning-subtle' => in_array($st, ['pendente', 'contingencia'], true),
            'bg-danger-subtle'  => $st === 'rejeitada',
            'bg-light'          => $st === 'cancelada',
        ])>
            <i class="bi bi-file-earmark-text me-1"></i>
            @if($st === 'autorizada')
                <strong>NF-e de devolução nº {{ $nota->numero }}</strong> autorizada
                @if($nota->chave_acesso)<span class="font-monospace text-muted d-block d-md-inline ms-md-1 text-break">{{ $nota->chave_acesso }}</span>@endif
                <span class="d-inline-flex gap-2 ms-md-2">
                    <a href="{{ route('app.notas-fiscais.danfe', $nota) }}" target="_blank" rel="noopener">DANFE</a>
                    <a href="{{ route('app.notas-fiscais.xml', $nota) }}">XML</a>
                    <a href="{{ route('app.notas-fiscais.show', $nota) }}">Abrir a nota</a>
                </span>
            @elseif(in_array($st, ['pendente', 'contingencia'], true))
                @if($nota->focus_status === \App\Services\EntradaNFe\NotaDevolucaoCompra::SEM_RESPOSTA)
                    <strong>O envio da NF-e de devolução ficou sem confirmação.</strong> O sistema está conferindo se a nota chegou; não emita de novo enquanto isso…
                @else
                    <strong>NF-e de devolução enviada</strong>, aguardando a SEFAZ…
                @endif
                <a href="{{ url()->current() }}#nota-dev-{{ $dev->id }}" class="ms-1" data-nota-pendente="{{ route('app.notas-fiscais.consultar', $nota) }}">Atualizar</a>
            @elseif($st === 'rejeitada')
                <strong>NF-e de devolução recusada:</strong> {{ $nota->focus_mensagem }}
            @else
                NF-e de devolução {{ $nota->numero ? 'nº ' . $nota->numero : '' }} <strong>{{ mb_strtolower($nota->status->label()) }}</strong>.
                <a href="{{ route('app.notas-fiscais.show', $nota) }}">Abrir a nota</a>
            @endif
        </div>
    @endif

    @if($previa && ! $dev->estornada())
        @if(isset($previa['erro']))
            <div class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Nota de devolução: {{ $previa['erro'] }}</div>
        @elseif(! $podeNotas)
            <div class="text-muted"><i class="bi bi-info-circle me-1"></i>A NF-e de devolução é emitida por quem emite notas (dono ou gerente).</div>
        @else
            <button class="btn btn-sm btn-outline-primary mt-1" type="button" data-bs-toggle="collapse"
                    data-bs-target="#notaForm{{ $dev->id }}" aria-expanded="{{ $aberto ? 'true' : 'false' }}" aria-controls="notaForm{{ $dev->id }}">
                <i class="bi bi-file-earmark-plus me-1"></i> {{ $nota ? 'Emitir a nota de novo' : 'Emitir nota de devolução' }}
            </button>
            <div @class(['collapse mt-2', 'show' => $aberto]) id="notaForm{{ $dev->id }}">
                <form method="POST" action="{{ route('app.entradas-nfe.devolucoes.nota', [$entrada, $dev->id]) }}"
                      class="border rounded p-2 bg-white"
                      data-confirm="Emitir a NF-e de devolução para {{ $previa['fornecedor']['nome'] }}? Ela vai para a SEFAZ e só sai com cancelamento.">
                    @csrf
                    <input type="hidden" name="dev_nota" value="{{ $dev->id }}">
                    <p class="mb-2">
                        Para <strong>{{ $previa['fornecedor']['nome'] }}</strong>
                        ({{ $previa['fornecedor']['cidade'] }}/{{ $previa['fornecedor']['uf'] }} —
                        {{ $previa['interna'] ? 'mesmo estado, CFOP 5' : 'outro estado, CFOP 6' }}…).
                        Mesmos preços e impostos da nota de compra, na quantidade devolvida, ligada à chave da compra.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Qtd.</th>
                                    <th>CFOP da compra</th>
                                    <th style="width:8rem">CFOP da devolução</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previa['itens'] as $pi)
                                    <tr>
                                        <td>{{ $pi['numero_item'] }}. {{ $pi['descricao'] }}</td>
                                        <td class="text-end text-nowrap">{{ $fmt($pi['quantidade'], 3) }} {{ $pi['unidade'] }}</td>
                                        <td>{{ $pi['cfop_compra'] }}</td>
                                        <td>
                                            <input type="text" inputmode="numeric" maxlength="4" pattern="[56][0-9]{3}" required
                                                   class="form-control form-control-sm font-monospace @if($pi['conferir']) border-warning @endif"
                                                   name="cfops[{{ $pi['id'] }}]" list="cfopsDevolucao{{ $dev->id }}"
                                                   value="{{ old('cfops.' . $pi['id'], $pi['cfop']) }}"
                                                   aria-label="CFOP da devolução de {{ $pi['descricao'] }}">
                                            @if($pi['conferir'])<div class="form-text text-warning-emphasis">confira</div>@endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <datalist id="cfopsDevolucao{{ $dev->id }}">
                        @foreach($sugestoesCfop as $fim => $nome)
                            <option value="{{ ($previa['interna'] ? '5' : '6') . $fim }}">{{ $nome }}</option>
                        @endforeach
                    </datalist>
                    @if($previa['misturado'])
                        <div class="text-danger mb-2"><i class="bi bi-exclamation-triangle me-1"></i>
                            Esta devolução tem item de bonificação (CFOP 5949/6949) junto com item de compra (5202/6202): a SEFAZ não aceita os dois
                            na mesma nota. Troque o CFOP da bonificação para o de devolução, ou estorne e registre duas devoluções.</div>
                    @elseif(collect($previa['itens'])->contains(fn ($i) => ! \App\Services\EntradaNFe\NotaDevolucaoCompra::ehCfopDevolucao($i['cfop'])))
                        <div class="text-muted mb-2"><i class="bi bi-info-circle me-1"></i>
                            Devolução de bonificação sai como nota normal (CFOP 5949/6949), ligada à nota de compra.</div>
                    @endif
                    @if(collect($previa['itens'])->contains('conferir', true))
                        <div class="text-warning-emphasis mb-2"><i class="bi bi-exclamation-circle me-1"></i>
                            O CFOP marcado com "confira" não é de compra para revenda (ex.: bonificação). Se tiver dúvida, pergunte ao contador.</div>
                    @endif
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small mb-1" for="natureza{{ $dev->id }}">Natureza da operação</label>
                            <input type="text" class="form-control form-control-sm" id="natureza{{ $dev->id }}" name="natureza" maxlength="60"
                                   value="{{ old('natureza', $previa['natureza']) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1" for="obs{{ $dev->id }}">Observação na nota (opcional)</label>
                            <input type="text" class="form-control form-control-sm" id="obs{{ $dev->id }}" name="observacao" maxlength="500"
                                   value="{{ old('observacao') }}" placeholder="Sai junto com o motivo da devolução">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary btn-toque">
                        <i class="bi bi-send me-1"></i> Emitir NF-e de devolução
                    </button>
                </form>
            </div>
        @endif
    @endif
</div>
