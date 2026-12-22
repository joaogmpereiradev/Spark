document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form');
    if (!form) return;

    const cnpjInput = document.getElementById('cnpj');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const passwordIcons = document.querySelectorAll('.password-icon');
    const submitButton = form.querySelector('button[type="submit"]');

    function getOrCreateFeedbackSpan(inputId, className) {
        let feedbackSpan = document.getElementById(inputId + '-feedback');
        if (!feedbackSpan) {
            const inputElement = document.getElementById(inputId);
            if (inputElement) {
                feedbackSpan = document.createElement('span');
                feedbackSpan.id = inputId + '-feedback';
                feedbackSpan.classList.add(className);
                inputElement.closest('.input-box').appendChild(feedbackSpan);
            }
        }
        return feedbackSpan;
    }

    const usernameFeedback = getOrCreateFeedbackSpan('username', 'feedback-message');
    const cnpjFeedback = getOrCreateFeedbackSpan('cnpj', 'feedback-message');
    const emailFeedback = getOrCreateFeedbackSpan('email', 'feedback-message');
    const passwordFeedback = getOrCreateFeedbackSpan('password', 'feedback-message');
    const passwordErrorSpan = getOrCreateFeedbackSpan('confirm_password', 'feedback-message');
    if (passwordErrorSpan) passwordErrorSpan.style.textAlign = 'left';

    let isUsernameAvailable = false;
    let isEmailAvailable = false;
    let isCnpjAvailable = true;

    function validateFormState() {
        if (!submitButton) return;
        let isFormValid = true;

        form.querySelectorAll('input[required]').forEach(input => {
            if (input.value.trim() === '') isFormValid = false;
        });
        if (!isUsernameAvailable || !isEmailAvailable || !isCnpjAvailable) {
            isFormValid = false;
        }
        if (passwordInput.value !== confirmPasswordInput.value) {
            isFormValid = false;
        }
        if (passwordFeedback && (passwordFeedback.classList.contains('fraca') || passwordFeedback.classList.contains('media'))) {
            isFormValid = false;
        }
        submitButton.disabled = !isFormValid;
    }

    function validaCNPJ(cnpj) {
        cnpj = String(cnpj).replace(/[^\d]+/g, '');
        if (cnpj === '' || cnpj.length !== 14 || /^(\d)\1+$/.test(cnpj)) return false;

        let tamanho = cnpj.length - 2;
        let numeros = cnpj.substring(0, tamanho);
        let digitos = cnpj.substring(tamanho);
        let soma = 0;
        let pos = tamanho - 7;
        for (let i = tamanho; i >= 1; i--) {
            soma += parseInt(numeros.charAt(tamanho - i), 10) * pos--;
            if (pos < 2) pos = 9;
        }
        let resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        if (resultado !== parseInt(digitos.charAt(0), 10)) return false;

        tamanho += 1;
        numeros = cnpj.substring(0, tamanho);
        soma = 0;
        pos = tamanho - 7;
        for (let i = tamanho; i >= 1; i--) {
            soma += parseInt(numeros.charAt(tamanho - i), 10) * pos--;
            if (pos < 2) pos = 9;
        }
        resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        return resultado === parseInt(digitos.charAt(1), 10);
    }

    function checkPasswords() {
        if (!passwordErrorSpan) return true;
        if (passwordInput.value !== confirmPasswordInput.value) {
            passwordErrorSpan.textContent = 'As senhas não coincidem!';
            passwordErrorSpan.className = 'feedback-message indisponivel';
            return false;
        }
        passwordErrorSpan.textContent = '';
        passwordErrorSpan.className = 'feedback-message';
        return true;
    }

    form.addEventListener('input', validateFormState);

    passwordIcons.forEach(icon => {
        icon.addEventListener('click', function () {
            const input = this.closest('.input-field').querySelector('.form-control');
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye', isPassword);
            icon.classList.toggle('fa-eye-slash', !isPassword);
        });
    });

    if (cnpjInput && cnpjFeedback) {
        cnpjInput.addEventListener('input', e => {
            let value = e.target.value.replace(/\D/g, '').slice(0, 14);
            e.target.value = value
                .replace(/^(\d{2})(\d)/, '$1.$2')
                .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                .replace(/\.(\d{3})(\d)/, '.$1/$2')
                .replace(/(\d{4})(\d)/, '$1-$2');

            const cnpjLimpo = value;
            isCnpjAvailable = false;

            if (cnpjLimpo.length < 14) {
                cnpjFeedback.textContent = '';
                cnpjFeedback.className = 'feedback-message';
                isCnpjAvailable = cnpjLimpo.length === 0;
                validateFormState();
                return;
            }

            if (!validaCNPJ(cnpjLimpo)) {
                cnpjFeedback.textContent = 'CNPJ inválido.';
                cnpjFeedback.className = 'feedback-message indisponivel';
                validateFormState();
                return;
            }

            fetch(`src/verificar_cnpj.php?cnpj=${encodeURIComponent(cnpjLimpo)}`)
                .then(r => r.json())
                .then(data => {
                    isCnpjAvailable = data.disponivel;
                    cnpjFeedback.textContent = data.disponivel ? '' : data.mensagem;
                    cnpjFeedback.className = 'feedback-message ' + (data.disponivel ? 'disponivel' : 'indisponivel');
                    validateFormState();
                })
                .catch(() => {
                    isCnpjAvailable = false;
                    validateFormState();
                });
        });
    }

    if (passwordInput && passwordFeedback) {
        passwordInput.addEventListener('input', () => {
            const senha = passwordInput.value;
            let forca = 0;
            let mensagem = '';
            let classeCss = '';

            if (senha.length > 0) {
                if (senha.length >= 6) forca++;
                if (/[a-z]/.test(senha)) forca++;
                if (/[A-Z]/.test(senha)) forca++;
                if (/\d/.test(senha)) forca++;
                if (/[^a-zA-Z0-9]/.test(senha)) forca++;

                switch (forca) {
                    case 1:
                    case 2:
                        mensagem = 'Senha fraca. É necessária uma senha forte.';
                        classeCss = 'fraca';
                        break;
                    case 3:
                    case 4:
                        mensagem = 'Senha média. Para se cadastrar, crie uma senha forte.';
                        classeCss = 'media';
                        break;
                    case 5:
                        mensagem = 'Senha forte!';
                        classeCss = 'forte';
                        break;
                    default:
                        mensagem = 'Senha muito fraca. É necessária uma senha forte.';
                        classeCss = 'fraca';
                }
            }

            passwordFeedback.textContent = mensagem;
            passwordFeedback.className = 'feedback-message ' + classeCss;
        });
    }

    let userTimer;
    if (usernameInput && usernameFeedback) {
        usernameInput.addEventListener('keyup', () => {
            clearTimeout(userTimer);
            const val = usernameInput.value;
            isUsernameAvailable = false;
            if (val.length < 3) {
                usernameFeedback.textContent = '';
                validateFormState();
                return;
            }
            userTimer = setTimeout(() => {
                fetch(`../cadastro-usuario/verificar_username.php?username=${encodeURIComponent(val)}`)
                    .then(r => r.json())
                    .then(d => {
                        isUsernameAvailable = d.disponivel;
                        usernameFeedback.textContent = d.disponivel ? '' : d.mensagem;
                        usernameFeedback.className = 'feedback-message' + (d.disponivel ? ' disponivel' : ' indisponivel');
                        validateFormState();
                    })
                    .catch(() => {
                        isUsernameAvailable = false;
                        validateFormState();
                    });
            }, 500);
        });
    }

    let emailTimer;
    if (emailInput && emailFeedback) {
        emailInput.addEventListener('keyup', () => {
            clearTimeout(emailTimer);
            const val = emailInput.value;
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            isEmailAvailable = false;
            if (val && !re.test(val)) {
                emailFeedback.textContent = 'Formato de e-mail inválido.';
                emailFeedback.className = 'feedback-message indisponivel';
                validateFormState();
                return;
            }
            if (!val) {
                emailFeedback.textContent = '';
                validateFormState();
                return;
            }
            emailTimer = setTimeout(() => {
                fetch(`../cadastro-usuario/verificar_email.php?email=${encodeURIComponent(val)}`)
                    .then(r => r.json())
                    .then(d => {
                        isEmailAvailable = d.disponivel;
                        emailFeedback.textContent = d.disponivel ? '' : d.mensagem;
                        emailFeedback.className = 'feedback-message ' + (d.disponivel ? 'disponivel' : 'indisponivel');
                        validateFormState();
                    })
                    .catch(() => {
                        isEmailAvailable = false;
                        validateFormState();
                    });
            }, 500);
        });
    }

    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('keyup', checkPasswords);
    }

    form.addEventListener('submit', e => {
        validateFormState();
        if (submitButton && submitButton.disabled) {
            e.preventDefault();
            alert('Por favor, corrija os erros ou preencha todos os campos obrigatórios.');
            checkPasswords();
            if (cnpjInput && cnpjInput.value.length > 0 && !validaCNPJ(cnpjInput.value)) {
                cnpjFeedback.textContent = 'CNPJ inválido.';
                cnpjFeedback.className = 'feedback-message indisponivel';
            }
        }
    });

    validateFormState();
});
