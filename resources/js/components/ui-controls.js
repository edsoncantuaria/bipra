// Componentes próprios sobre os campos do formulário: seleção (listbox),
// calendário, caixa de marcar, arquivo e quantidade com passo.
// O campo original fica oculto e continua sendo a fonte do valor
// (name, x-model e envio do formulário intactos); nada nativo fica visível.

const disparar = (campo) => {
    campo.dispatchEvent(new Event('input', { bubbles: true }));
    campo.dispatchEvent(new Event('change', { bubbles: true }));
};

const fecharFora = (raiz, fechar) => {
    const fora = (e) => {
        if (!raiz.contains(e.target)) {
            fechar();
            document.removeEventListener('mousedown', fora);
        }
    };
    document.addEventListener('mousedown', fora);
};

function melhorarSelecao(select) {
    if (select.dataset.uiPronto) return;
    select.dataset.uiPronto = '1';
    const caixa = document.createElement('span');
    caixa.className = 'ui-selecao';
    select.before(caixa);
    caixa.append(select);
    select.classList.add('ui-oculto');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'ui-selecao-botao';
    botao.setAttribute('aria-haspopup', 'listbox');
    botao.setAttribute('aria-expanded', 'false');
    if (select.dataset.testid) {
        botao.dataset.testid = select.dataset.testid;
        delete select.dataset.testid;
    }
    if (select.id) {
        botao.id = select.id;
        select.removeAttribute('id');
    }
    const rotulo = select.getAttribute('aria-label');
    if (rotulo) botao.setAttribute('aria-label', rotulo);
    botao.innerHTML = '<span data-rotulo></span><span class="ui-seta" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path data-morph-chev d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
    caixa.append(botao);

    const lista = document.createElement('ul');
    lista.className = 'ui-selecao-lista';
    lista.setAttribute('role', 'listbox');
    if (rotulo) lista.setAttribute('aria-label', rotulo);
    lista.hidden = true;
    caixa.append(lista);

    const sincronizar = () => {
        const atual = select.options[select.selectedIndex];
        const texto = atual ? atual.textContent.trim() : '';
        botao.querySelector('[data-rotulo]').textContent = texto;
        if (rotulo) botao.setAttribute('aria-label', texto ? rotulo + ': ' + texto : rotulo);
        botao.disabled = select.disabled;
        lista.innerHTML = '';
        [...select.options].forEach((opcao, i) => {
            const item = document.createElement('li');
            item.setAttribute('role', 'option');
            item.dataset.valor = opcao.value;
            item.setAttribute('aria-selected', String(i === select.selectedIndex));
            if (opcao.disabled) item.setAttribute('aria-disabled', 'true');
            item.textContent = opcao.textContent.trim();
            item.addEventListener('mouseenter', () => pintar(i));
            item.addEventListener('mousedown', (e) => {
                e.preventDefault();
                if (!opcao.disabled) escolher(i);
            });
            lista.append(item);
        });
    };
    let ativa = 0;
    const pintar = (i) => {
        ativa = i;
        [...lista.children].forEach((item, n) => item.classList.toggle('ativa', n === i));
    };
    const fechar = () => {
        lista.hidden = true;
        botao.setAttribute('aria-expanded', 'false');
    };
    const abrir = () => {
        sincronizar();
        pintar(Math.max(0, select.selectedIndex));
        lista.hidden = false;
        botao.setAttribute('aria-expanded', 'true');
        fecharFora(caixa, fechar);
    };
    const escolher = (i) => {
        select.selectedIndex = i;
        sincronizar();
        fechar();
        botao.focus();
        disparar(select);
    };
    botao.addEventListener('click', () => (lista.hidden ? abrir() : fechar()));
    botao.addEventListener('focus', sincronizar);
    botao.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (lista.hidden) abrir();
            else {
                pintar(Math.min(lista.children.length - 1, Math.max(0, ativa + (e.key === 'ArrowDown' ? 1 : -1))));
                lista.children[ativa]?.scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'Escape') fechar();
        else if ((e.key === 'Enter' || e.key === ' ') && !lista.hidden) {
            e.preventDefault();
            escolher(ativa);
        } else if (e.key === 'Home' && !lista.hidden) pintar(0);
        else if (e.key === 'End' && !lista.hidden) pintar(lista.children.length - 1);
    });
    select.addEventListener('change', sincronizar);
    sincronizar();
}

const dois = (n) => String(n).padStart(2, '0');
const paraBr = (iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
};
const paraIso = (br) => {
    const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec((br || '').trim());
    if (!m) return '';
    const d = new Date(Number(m[3]), Number(m[2]) - 1, Number(m[1]));
    return d.getDate() === Number(m[1]) && d.getMonth() === Number(m[2]) - 1
        ? `${m[3]}-${m[2]}-${m[1]}`
        : '';
};

function melhorarData(campo) {
    if (campo.dataset.uiPronto) return;
    campo.dataset.uiPronto = '1';
    const caixa = document.createElement('span');
    caixa.className = 'ui-data';
    campo.before(caixa);
    caixa.append(campo);
    campo.classList.add('ui-oculto');
    campo.tabIndex = -1;
    campo.setAttribute('aria-hidden', 'true');

    const visivel = document.createElement('input');
    visivel.type = 'text';
    visivel.inputMode = 'numeric';
    visivel.autocomplete = 'off';
    visivel.placeholder = 'dd/mm/aaaa';
    visivel.className = 'ui-data-entrada';
    if (campo.dataset.testid) {
        visivel.dataset.testid = campo.dataset.testid;
        delete campo.dataset.testid;
    }
    if (campo.id) {
        visivel.id = campo.id;
        campo.removeAttribute('id');
    }
    const rotulo = campo.getAttribute('aria-label');
    if (rotulo) visivel.setAttribute('aria-label', rotulo);
    caixa.append(visivel);

    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'ui-data-botao';
    botao.setAttribute('aria-label', 'Abrir calendário');
    botao.setAttribute('aria-expanded', 'false');
    botao.innerHTML = '<span class="ui-data-icone" aria-hidden="true"></span>';
    caixa.append(botao);

    const calendario = document.createElement('div');
    calendario.className = 'ui-calendario';
    calendario.setAttribute('role', 'dialog');
    calendario.setAttribute('aria-label', 'Escolher data');
    calendario.hidden = true;
    caixa.append(calendario);

    const sincronizar = () => {
        if (document.activeElement !== visivel) visivel.value = paraBr(campo.value);
        visivel.disabled = campo.disabled;
        botao.disabled = campo.disabled;
    };
    visivel.addEventListener('input', () => {
        const d = visivel.value.replace(/\D/g, '').slice(0, 8);
        visivel.value =
            d.length > 4 ? `${d.slice(0, 2)}/${d.slice(2, 4)}/${d.slice(4)}` : d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d;
        const iso = paraIso(visivel.value);
        if (iso && iso !== campo.value) {
            campo.value = iso;
            disparar(campo);
        }
    });
    visivel.addEventListener('blur', sincronizar);
    visivel.addEventListener('focus', sincronizar);
    campo.addEventListener('change', sincronizar);

    let mes = new Date();
    mes.setDate(1);
    const desenhar = () => {
        const nomeMes = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' }).format(mes);
        const primeiro = new Date(mes.getFullYear(), mes.getMonth(), 1);
        const inicio = new Date(primeiro);
        inicio.setDate(1 - ((primeiro.getDay() + 6) % 7));
        const dias = Array.from({ length: 42 }, (_, i) => {
            const d = new Date(inicio);
            d.setDate(inicio.getDate() + i);
            const iso = `${d.getFullYear()}-${dois(d.getMonth() + 1)}-${dois(d.getDate())}`;
            const bloqueado = (campo.min && iso < campo.min) || (campo.max && iso > campo.max);
            return `<button type="button" data-dia="${iso}" ${bloqueado ? 'disabled' : ''} aria-pressed="${iso === campo.value}" aria-label="${new Intl.DateTimeFormat('pt-BR', { dateStyle: 'full' }).format(d)}" class="${d.getMonth() !== mes.getMonth() ? 'fora' : ''} ${iso === campo.value ? 'escolhido' : ''}">${d.getDate()}</button>`;
        }).join('');
        calendario.innerHTML = `<div class="ui-calendario-topo">
            <button type="button" data-mes="-1" aria-label="Mês anterior">‹</button>
            <strong>${nomeMes}</strong>
            <button type="button" data-mes="1" aria-label="Mês seguinte">›</button></div>
          <div class="ui-calendario-semana" aria-hidden="true">${['seg', 'ter', 'qua', 'qui', 'sex', 'sáb', 'dom'].map((d) => `<span>${d}</span>`).join('')}</div>
          <div class="ui-calendario-grade">${dias}</div>`;
        calendario.querySelectorAll('[data-mes]').forEach((b) =>
            b.addEventListener('click', () => {
                mes = new Date(mes.getFullYear(), mes.getMonth() + Number(b.dataset.mes), 1);
                desenhar();
            }),
        );
        calendario.querySelectorAll('[data-dia]').forEach((b) =>
            b.addEventListener('click', () => {
                campo.value = b.dataset.dia;
                visivel.value = paraBr(campo.value);
                calendario.hidden = true;
                botao.setAttribute('aria-expanded', 'false');
                visivel.focus();
                disparar(campo);
            }),
        );
    };
    botao.addEventListener('click', () => {
        if (calendario.hidden) {
            const base = campo.value ? new Date(`${campo.value}T12:00:00`) : new Date();
            mes = new Date(base.getFullYear(), base.getMonth(), 1);
            desenhar();
            calendario.hidden = false;
            botao.setAttribute('aria-expanded', 'true');
            fecharFora(caixa, () => {
                calendario.hidden = true;
                botao.setAttribute('aria-expanded', 'false');
            });
        } else {
            calendario.hidden = true;
            botao.setAttribute('aria-expanded', 'false');
        }
    });
    sincronizar();
}

function melhorarCaixa(campo) {
    if (campo.dataset.uiPronto) return;
    campo.dataset.uiPronto = '1';
    campo.classList.add('ui-oculto');
    campo.tabIndex = -1;
    campo.setAttribute('aria-hidden', 'true');
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'ui-caixa';
    botao.setAttribute('role', 'checkbox');
    const rotulo = campo.closest('label')?.textContent.trim().replace(/\s+/g, ' ');
    if (rotulo) botao.setAttribute('aria-label', rotulo);
    botao.innerHTML = '<span aria-hidden="true"></span>';
    campo.after(botao);
    const sincronizar = () => {
        botao.setAttribute('aria-checked', String(campo.checked));
        botao.disabled = campo.disabled;
    };
    botao.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        campo.checked = !campo.checked;
        sincronizar();
        disparar(campo);
    });
    campo.addEventListener('change', sincronizar);
    sincronizar();
}

function melhorarArquivo(campo) {
    if (campo.dataset.uiPronto) return;
    campo.dataset.uiPronto = '1';
    const obrigatorio = campo.required;
    campo.required = false;
    campo.classList.add('ui-oculto');
    campo.tabIndex = -1;
    campo.setAttribute('aria-hidden', 'true');
    const caixa = document.createElement('span');
    caixa.className = 'ui-arquivo';
    campo.after(caixa);
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'ui-arquivo-botao';
    botao.textContent = 'Escolher arquivo';
    const nome = document.createElement('span');
    nome.className = 'ui-arquivo-nome';
    nome.textContent = 'Nenhum arquivo escolhido';
    const remover = document.createElement('button');
    remover.type = 'button';
    remover.className = 'ui-arquivo-remover';
    remover.textContent = 'Remover';
    remover.hidden = true;
    caixa.append(botao, nome, remover);
    if (campo.id) {
        botao.id = campo.id;
        campo.removeAttribute('id');
    }
    const sincronizar = () => {
        const arquivo = campo.files?.[0];
        nome.textContent = arquivo ? arquivo.name : 'Nenhum arquivo escolhido';
        botao.textContent = arquivo ? 'Trocar arquivo' : 'Escolher arquivo';
        remover.hidden = !arquivo;
    };
    botao.addEventListener('click', () => campo.click());
    remover.addEventListener('click', () => {
        campo.value = '';
        sincronizar();
        disparar(campo);
    });
    campo.addEventListener('change', sincronizar);
    if (obrigatorio) {
        campo.form?.addEventListener('submit', (e) => {
            if (!campo.files?.length) {
                e.preventDefault();
                nome.textContent = 'Escolha um arquivo para continuar.';
                nome.classList.add('ui-arquivo-erro');
                botao.focus();
            }
        });
    }
    sincronizar();
}

function melhorarNumero(campo) {
    if (campo.dataset.uiPronto) return;
    campo.dataset.uiPronto = '1';
    campo.classList.add('ui-numero-entrada');
    const caixa = document.createElement('span');
    caixa.className = 'ui-numero';
    campo.before(caixa);
    caixa.append(campo);
    const passo = Number(campo.step) > 0 ? Number(campo.step) : 1;
    const criar = (texto, delta, rotulo) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'ui-numero-passo';
        b.textContent = texto;
        b.setAttribute('aria-label', rotulo);
        b.addEventListener('click', () => {
            const atual = Number(campo.value) || 0;
            let novo = atual + delta;
            if (campo.min !== '') novo = Math.max(Number(campo.min), novo);
            if (campo.max !== '') novo = Math.min(Number(campo.max), novo);
            campo.value = String(novo);
            disparar(campo);
            campo.focus();
        });
        return b;
    };
    caixa.prepend(criar('−', -passo, 'Diminuir quantidade'));
    caixa.append(criar('+', passo, 'Aumentar quantidade'));
}

export function initUiControls(raiz = document) {
    const aplicar = (escopo) => {
        escopo.querySelectorAll?.('select:not([data-ui-pronto])').forEach(melhorarSelecao);
        escopo.querySelectorAll?.('input[type="date"]:not([data-ui-pronto])').forEach(melhorarData);
        escopo.querySelectorAll?.('input[type="checkbox"]:not([data-ui-pronto])').forEach(melhorarCaixa);
        escopo.querySelectorAll?.('input[type="file"]:not([data-ui-pronto])').forEach(melhorarArquivo);
        escopo.querySelectorAll?.('input[type="number"]:not([data-ui-pronto])').forEach(melhorarNumero);
    };
    aplicar(raiz);
    const observador = new MutationObserver((mutacoes) => {
        for (const m of mutacoes) {
            for (const no of m.addedNodes) {
                if (no.nodeType === 1) aplicar(no.parentElement || raiz);
            }
        }
    });
    observador.observe(document.body, { childList: true, subtree: true });
}
