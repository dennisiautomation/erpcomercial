/*
 * Reduz as fotos NO NAVEGADOR antes de enviar (11/12/2026, STILO VINTE).
 *
 * Por quê: no iPhone a foto sai no tamanho original (10–25 MB cada). No cadastro de
 * produto, com várias em "Mais fotos", o envio passou de 50 MB e o nginx do host
 * devolveu a página crua "413 Request Entity Too Large" — o Laravel nem via o pedido
 * (89 a 224 MB em 10–11/12). Subir o limite não resolve: o PHP aceita 48 MB por envio
 * e cada foto tem teto de 10 MB na validação.
 *
 * Como: vale para QUALQUER <input type="file"> do ERP (produto, mais fotos, grade,
 * loja online). Ao escolher a foto, ela é redesenhada com no máximo 2000 px no lado
 * maior (JPEG 85%; PNG continua PNG para não perder a transparência de logo) e trocada
 * dentro do próprio input. Arquivo que não é imagem, ou já pequeno, passa intacto.
 * Para desligar num campo: data-foto-reduzir="nao".
 *
 * O envio espera a redução terminar: o listener de submit fica no window em captura,
 * ANTES da trava de envio único do erp-core.js (que está no document). Se ainda assim o
 * total passar de 45 MB, a tela avisa em vez de mostrar a página do nginx.
 */
(function () {
    'use strict';

    const LADO_MAX = 2000;
    const QUALIDADE = 0.85;
    const PULAR_ABAIXO = 1.5 * 1024 * 1024;   // foto já leve e pequena não é mexida
    const LIMITE_ENVIO = 45 * 1024 * 1024;    // folga sob o post_max_size (48M) e o nginx (50M)
    const PNG_PESADO = 4 * 1024 * 1024;       // acima disto o PNG reduzido tenta WebP

    const pendentes = new WeakMap();          // form -> Set<Promise>
    const sequencia = new WeakMap();          // input -> nº da última escolha

    const ehFoto = (f) => /^image\/(jpe?g|png|webp|heic|heif)$/i.test(f.type || '')
        || /\.(jpe?g|png|webp|heic|heif)$/i.test(f.name || '');
    const soma = (lista) => lista.reduce((s, f) => s + (f.size || 0), 0);
    const mb = (b) => (b / 1024 / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' MB';

    function carregar(file) {
        return new Promise((ok, erro) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => ok({ img, url });
            img.onerror = () => { URL.revokeObjectURL(url); erro(new Error('não decodificou')); };
            img.src = url;
        });
    }

    async function reduzir(file) {
        if (!ehFoto(file)) return file;
        const png = /png$/i.test(file.type || '') || /\.png$/i.test(file.name || '');
        const heic = /hei[cf]/i.test(file.type || '') || /\.hei[cf]$/i.test(file.name || '');

        let carregada;
        try { carregada = await carregar(file); } catch (_) { return file; } // navegador não abre: vai como está
        const { img, url } = carregada;
        try {
            const w = img.naturalWidth, h = img.naturalHeight;
            if (!w || !h) return file;
            const escala = Math.min(1, LADO_MAX / Math.max(w, h));
            if (escala === 1 && file.size <= PULAR_ABAIXO && !heic) return file;

            const cw = Math.round(w * escala), ch = Math.round(h * escala);
            const canvas = document.createElement('canvas');
            canvas.width = cw;
            canvas.height = ch;
            const ctx = canvas.getContext('2d');
            if (!png) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cw, ch); }
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(img, 0, 0, cw, ch);

            let tipo = png ? 'image/png' : 'image/jpeg';
            let blob = await new Promise((r) => canvas.toBlob(r, tipo, QUALIDADE));
            // PNG que segue pesado (foto salva como PNG, print) vai em WebP: mantém a
            // transparência e cabe no teto de 10 MB da validação.
            if (png && blob && blob.size > PNG_PESADO) {
                const webp = await new Promise((r) => canvas.toBlob(r, 'image/webp', QUALIDADE));
                if (webp && webp.type === 'image/webp' && webp.size < blob.size) { blob = webp; tipo = 'image/webp'; }
            }
            canvas.width = canvas.height = 0; // devolve a memória (o iPhone é apertado)
            if (!blob || (blob.size >= file.size && !heic)) return file;

            const base = String(file.name || 'foto').replace(/\.[^.]+$/, '');
            const nome = tipo === 'image/png' ? file.name : base + (tipo === 'image/webp' ? '.webp' : '.jpg');
            return new File([blob], nome, { type: tipo, lastModified: Date.now() });
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    function aviso(input, texto, cor) {
        let el = input.nextElementSibling;
        if (!el || !el.classList.contains('foto-reduzir-aviso')) {
            if (!texto) return;
            el = document.createElement('div');
            el.className = 'form-text foto-reduzir-aviso';
            input.insertAdjacentElement('afterend', el);
        }
        el.textContent = texto || '';
        el.style.color = cor || '';
        el.hidden = !texto;
    }

    function erro(msg) {
        if (window.ERP && typeof window.ERP.toast === 'function') {
            window.ERP.toast(msg, 'danger', { title: 'Fotos', duration: 0 });
        } else {
            window.alert(msg);
        }
    }

    function registrar(form, tarefa) {
        if (!form) return;
        let set = pendentes.get(form);
        if (!set) { set = new Set(); pendentes.set(form, set); }
        set.add(tarefa);
        tarefa.finally(() => set.delete(tarefa));
    }

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
        if (input.dataset.fotoReduzir === 'nao' || typeof DataTransfer === 'undefined') return;
        const arquivos = [...(input.files || [])];
        if (!arquivos.length || !arquivos.some(ehFoto)) return;

        const minha = (sequencia.get(input) || 0) + 1;
        sequencia.set(input, minha);

        const tarefa = (async () => {
            aviso(input, arquivos.length > 1 ? 'Preparando as fotos…' : 'Preparando a foto…', '#6c757d');
            const prontos = [];
            for (const f of arquivos) prontos.push(await reduzir(f)); // uma por vez: memória do celular
            if (sequencia.get(input) !== minha) return;                // escolheu outras no meio
            if (prontos.every((f, i) => f === arquivos[i])) { aviso(input, ''); return; }

            const dt = new DataTransfer();
            prontos.forEach((f) => dt.items.add(f));
            input.files = dt.files;

            const antes = soma(arquivos), depois = soma(prontos);
            aviso(input, `Foto${prontos.length > 1 ? 's' : ''} pronta${prontos.length > 1 ? 's' : ''} para enviar (${mb(antes)} → ${mb(depois)}).`, '#198754');
        })().catch(() => { if (sequencia.get(input) === minha) aviso(input, ''); });

        registrar(input.form, tarefa);
    }, true);

    window.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        const set = pendentes.get(form);
        if (set && set.size) {
            e.preventDefault();
            e.stopImmediatePropagation();
            if (form.dataset.fotoAguardando === '1') return;
            form.dataset.fotoAguardando = '1';
            const quem = e.submitter;
            Promise.allSettled([...set]).then(() => {
                delete form.dataset.fotoAguardando;
                if (quem && quem.form === form && !quem.disabled) form.requestSubmit(quem);
                else form.requestSubmit();
            });
            return;
        }

        const total = [...form.querySelectorAll('input[type="file"]')]
            .reduce((s, i) => s + soma([...(i.files || [])]), 0);
        if (total > LIMITE_ENVIO) {
            e.preventDefault();
            e.stopImmediatePropagation();
            erro(`Os arquivos somam ${mb(total)} e cada envio aceita até 45 MB. Envie menos fotos de cada vez.`);
        }
    }, true);
})();
