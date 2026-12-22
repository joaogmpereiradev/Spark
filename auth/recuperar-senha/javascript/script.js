// Recuperação de senha: confirmação local de e-mail e mensagens do servidor.
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const erroServidor = document.getElementById('erro-servidor');
    const sucessoServidor = document.getElementById('sucesso-servidor');

    if (sucessoServidor && params.get('enviado') === '1') {
        sucessoServidor.textContent = 'Se o e-mail informado estiver cadastrado, enviaremos um link para redefinir a senha. Verifique sua caixa de entrada e o spam.';
        sucessoServidor.style.display = 'block';
    }

    if (erroServidor) {
        let mensagem = '';
        if (params.get('erro') === 'email') {
            mensagem = 'Informe um e-mail válido e confirme exatamente o mesmo endereço.';
        } else if (params.get('erro') === 'limite') {
            mensagem = 'Muitas solicitações em pouco tempo. Aguarde alguns minutos e tente novamente.';
        } else if (params.get('erro') === 'token') {
            mensagem = 'Este link de redefinição é inválido, expirou ou já foi utilizado. Solicite um novo link.';
        }

        if (mensagem !== '') {
            erroServidor.textContent = mensagem;
            erroServidor.style.display = 'block';
        }
    }

    const form = document.getElementById('form');
    const emailInput = document.getElementById('email');
    const confirmEmailInput = document.getElementById('confirm_email');
    const emailErrorSpan = document.getElementById('email-error');

    form.addEventListener('submit', function(event) {
        const email = emailInput.value;
        const confirmEmail = confirmEmailInput.value;

        if (email !== confirmEmail) {
            event.preventDefault();
            emailErrorSpan.textContent = 'Os e-mails digitados não são iguais.';
            emailErrorSpan.style.display = 'block';
            emailInput.classList.add('error');
            confirmEmailInput.classList.add('error');
        } else {
            emailErrorSpan.style.display = 'none';
            emailInput.classList.remove('error');
            confirmEmailInput.classList.remove('error');
        }
    });

    confirmEmailInput.addEventListener('input', function() {
        emailErrorSpan.style.display = 'none';
        emailInput.classList.remove('error');
        confirmEmailInput.classList.remove('error');
    });
});
