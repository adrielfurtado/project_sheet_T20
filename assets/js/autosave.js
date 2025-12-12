const form = document.getElementById('formFicha');
let timeout = null;

function salvarDados() {
    const formData = new FormData(form);

    fetch('api_salvar.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.nova_foto) {
            const imgPreview = document.getElementById('img-preview');
            imgPreview.src = data.nova_foto + "?t=" + new Date().getTime();
        }
    })
    .catch(error => {
        console.error('Erro ao salvar:', error);
    });
}

form.addEventListener('input', function(e) {
    if (e.target.type === 'file') return;

    clearTimeout(timeout);
    timeout = setTimeout(() => {
        salvarDados();
    }, 1000);
});

form.addEventListener('change', function(e) {
    salvarDados();
});