const somDado = new Audio('assets/sounds/dado.mp3');
let timerToast = null;

const imgDadoHTML = '<img src="assets/img/dado.png" style="width:25px; height:25px; vertical-align:middle; filter:drop-shadow(0 2px 2px rgba(0,0,0,0.5));">';

function rolarAtributo(nomeAtributo, valorAtributo) {
    tocarSom();
    const d20 = Math.floor(Math.random() * 20) + 1;
    const valorNum = parseInt(valorAtributo) || 0;
    const total = d20 + valorNum;

    let classeResultado = 'dado-resultado';
    if (d20 === 20) classeResultado += ' critico';
    else if (d20 === 1) classeResultado += ' desastre';

    mostrarToast(`Teste de ${nomeAtributo}`, total, `${d20} (d20) + ${valorNum}`, classeResultado);

    enviarParaMestre(`Teste de ${nomeAtributo}`, `${total} (🎲${d20} + ${valorNum})`);
}

function rolarFormulaPersonalizada() {
    const formulaInput = document.getElementById('inputFormula').value.toLowerCase().replace(/\s/g, ''); 
    const motivoInput = document.getElementById('inputMotivo').value || 'Rolagem';
    
    if (!formulaInput) { alert("Digite uma fórmula! Ex: 2d6+3"); return; }

    tocarSom();

    let logDetalhes = [];
    let totalGeral = 0;

    const partes = formulaInput.split(/([+-])/).filter(Boolean);
    let operadorAtual = 1;

    for (let parte of partes) {
        if (parte === '+') { operadorAtual = 1; continue; }
        if (parte === '-') { operadorAtual = -1; continue; }

        if (parte.includes('d')) {
            const [qtdStr, faceStr] = parte.split('d');
            const qtd = parseInt(qtdStr) || 1; 
            const face = parseInt(faceStr);

            let subTotal = 0;
            let resultados = [];

            for (let i = 0; i < qtd; i++) {
                const roll = Math.floor(Math.random() * face) + 1;
                resultados.push(roll);
                subTotal += roll;
            }
            
            totalGeral += (subTotal * operadorAtual);
            logDetalhes.push(`[${resultados.join(',')}]`);
        } 
        else {
            const num = parseInt(parte);
            if (!isNaN(num)) {
                totalGeral += (num * operadorAtual);
                logDetalhes.push(`${num}`);
            }
        }
    }

    document.getElementById('modalRolador').style.display = 'none';

    mostrarToast(motivoInput, totalGeral, `${imgDadoHTML} ${logDetalhes.join('+')}`, 'dado-resultado');

    enviarParaMestre(`${motivoInput}`, `${totalGeral} (Dados: ${logDetalhes.join('+')})`);
}

function tocarSom() {
    somDado.currentTime = 0;
    somDado.play().catch(e => console.log("Som bloqueado pelo navegador"));
}

function mostrarToast(titulo, valor, detalhes, classeCSS) {
    const modal = document.getElementById('modalDados');
    const tituloEl = document.getElementById('tituloRolagem');
    const resultadoEl = document.getElementById('resultadoValor');
    const detalhesEl = document.getElementById('detalhesRolagem');
    const dadoSvg = document.querySelector('.dado-animacao');

    tituloEl.innerText = titulo;
    resultadoEl.className = classeCSS;
    resultadoEl.innerText = valor;
    
    detalhesEl.innerHTML = detalhes;

    if (dadoSvg) {
        dadoSvg.innerHTML = imgDadoHTML.replace('width:25px', 'width:60px').replace('height:25px', 'height:60px');
    }

    modal.style.display = 'block';
    
    if (timerToast) clearTimeout(timerToast);
    timerToast = setTimeout(() => { modal.style.display = 'none'; }, 8000);
}

function enviarParaMestre(acao, resultado) {
    const inputId = document.querySelector('input[name="ficha_id"]');
    if (inputId) {
        const formData = new FormData();
        formData.append('acao', 'salvar_rolagem');
        formData.append('ficha_id', inputId.value);
        formData.append('rolagem', `${acao}: ${resultado}`);

        fetch('api_salvar.php', { method: 'POST', body: formData }).catch(e => console.error(e));
    }
}