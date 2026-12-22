document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    const form = $('form');
    if (!form) return;

    const cpfInput = $('cpf');
    const usernameInput = $('username');
    const emailInput = $('email');
    const passwordInput = $('password');
    const confirmPasswordInput = $('confirm_password');
    const passwordIcons = document.querySelectorAll('.password-icon');
    const submitButton = form.querySelector('button[type="submit"]');

    const usernameFeedback = $('username-feedback');
    const cpfFeedback = $('cpf-feedback');
    const emailFeedback = $('email-feedback');
    const passwordFeedback = $('password-feedback');
    const passwordErrorSpan = $('password-error');

    let usernameAvailable = false;
    let emailAvailable = false;
    let cpfAvailable = true;

    const validarCpf = (valor) => {
        const cpf = String(valor).replace(/\D/g, '');
        if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;

        let soma = 0;
        for (let i = 1; i <= 9; i++) soma += parseInt(cpf.substring(i - 1, i), 10) * (11 - i);
        let resto = (soma * 10) % 11;
        if (resto === 10 || resto === 11) resto = 0;
        if (resto !== parseInt(cpf.substring(9, 10), 10)) return false;

        soma = 0;
        for (let i = 1; i <= 10; i++) soma += parseInt(cpf.substring(i - 1, i), 10) * (12 - i);
        resto = (soma * 10) % 11;
        if (resto === 10 || resto === 11) resto = 0;
        return resto === parseInt(cpf.substring(10, 11), 10);
    };

    const validateFormState = () => {
        if (!submitButton) return;

        let valid = true;

        form.querySelectorAll('input[required]').forEach((input) => {
            if (input.value.trim() === '') valid = false;
        });

        if (!usernameAvailable || !emailAvailable || !cpfAvailable) valid = false;

        const senhaFraca = passwordFeedback &&
            (passwordFeedback.classList.contains('fraca') || passwordFeedback.classList.contains('media'));

        if (
            passwordInput.value !== confirmPasswordInput.value ||
            senhaFraca
        ) {
            valid = false;
        }

        submitButton.disabled = !valid;
    };

    const jsonRequest = (url) => fetch(url)
        .then((response) => {
            if (!response.ok) throw new Error('Falha na requisição');
            return response.json();
        });

    form.addEventListener('input', validateFormState);

    passwordIcons.forEach((icon) => {
        icon.addEventListener('click', () => {
            const input = icon.closest('.input-field')?.querySelector('.form-control');
            if (!input) return;

            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            icon.classList.toggle('fa-eye', mostrar);
            icon.classList.toggle('fa-eye-slash', !mostrar);
        });
    });

    if (cpfInput) {
        cpfInput.addEventListener('input', (event) => {
            const value = event.target.value.replace(/\D/g, '').slice(0, 11);
            event.target.value = value
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        });
    }

    if (cpfInput && cpfFeedback) {
        cpfInput.addEventListener('input', () => {
            const cpfLimpo = cpfInput.value.replace(/\D/g, '');
            cpfAvailable = false;

            if (cpfLimpo.length === 0) {
                cpfFeedback.textContent = '';
                cpfFeedback.className = 'feedback-message';
                cpfAvailable = true;
                validateFormState();
                return;
            }

            if (cpfLimpo.length < 11) {
                cpfFeedback.textContent = 'CPF incompleto.';
                cpfFeedback.className = 'feedback-message indisponivel';
                validateFormState();
                return;
            }

            if (!validarCpf(cpfLimpo)) {
                cpfFeedback.textContent = 'CPF inválido.';
                cpfFeedback.className = 'feedback-message indisponivel';
                validateFormState();
                return;
            }

            jsonRequest(`verificar_cpf.php?cpf=${encodeURIComponent(cpfLimpo)}`)
                .then((data) => {
                    cpfAvailable = Boolean(data.disponivel);
                    cpfFeedback.textContent = data.disponivel ? 'CPF disponível!' : data.mensagem;
                    cpfFeedback.className = 'feedback-message ' + (data.disponivel ? 'disponivel' : 'indisponivel');
                    validateFormState();
                })
                .catch(() => {
                    cpfAvailable = false;
                    cpfFeedback.textContent = 'Não foi possível verificar o CPF.';
                    cpfFeedback.className = 'feedback-message indisponivel';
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
                        mensagem = 'Senha fraca';
                        classeCss = 'fraca';
                        break;
                    case 3:
                    case 4:
                        mensagem = 'Senha média';
                        classeCss = 'media';
                        break;
                    case 5:
                        mensagem = 'Senha forte';
                        classeCss = 'forte';
                        break;
                    default:
                        mensagem = 'Senha muito fraca';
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
            const valor = usernameInput.value;
            usernameAvailable = false;

            if (valor.length < 3) {
                usernameFeedback.textContent = '';
                validateFormState();
                return;
            }

            userTimer = setTimeout(() => {
                jsonRequest(`verificar_username.php?username=${encodeURIComponent(valor)}`)
                    .then((data) => {
                        usernameAvailable = Boolean(data.disponivel);
                        usernameFeedback.textContent = data.disponivel ? '' : data.mensagem;
                        usernameFeedback.className = 'feedback-message' + (data.disponivel ? ' disponivel' : ' indisponivel');
                        validateFormState();
                    })
                    .catch(() => {
                        usernameAvailable = false;
                        usernameFeedback.textContent = 'Não foi possível verificar o username.';
                        usernameFeedback.className = 'feedback-message indisponivel';
                        validateFormState();
                    });
            }, 500);
        });
    }

    let emailTimer;
    if (emailInput && emailFeedback) {
        emailInput.addEventListener('keyup', () => {
            clearTimeout(emailTimer);
            const valor = emailInput.value;
            const formatoValido = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
            emailAvailable = false;

            if (valor && !formatoValido) {
                emailFeedback.textContent = 'Formato de e-mail inválido.';
                emailFeedback.className = 'feedback-message indisponivel';
                validateFormState();
                return;
            }

            if (!valor) {
                emailFeedback.textContent = '';
                validateFormState();
                return;
            }

            emailTimer = setTimeout(() => {
                jsonRequest(`verificar_email.php?email=${encodeURIComponent(valor)}`)
                    .then((data) => {
                        emailAvailable = Boolean(data.disponivel);
                        emailFeedback.textContent = data.disponivel ? '' : data.mensagem;
                        emailFeedback.className = 'feedback-message ' + (data.disponivel ? 'disponivel' : 'indisponivel');
                        validateFormState();
                    })
                    .catch(() => {
                        emailAvailable = false;
                        emailFeedback.textContent = 'Não foi possível verificar o e-mail.';
                        emailFeedback.className = 'feedback-message indisponivel';
                        validateFormState();
                    });
            }, 500);
        });
    }

    const checkPasswords = () => {
        if (!passwordErrorSpan) return;

        if (passwordInput.value !== confirmPasswordInput.value) {
            passwordErrorSpan.textContent = 'As senhas não coincidem!';
            passwordErrorSpan.classList.add('indisponivel');
        } else {
            passwordErrorSpan.textContent = '';
            passwordErrorSpan.classList.remove('indisponivel');
        }
    };

    passwordInput?.addEventListener('keyup', checkPasswords);
    confirmPasswordInput?.addEventListener('keyup', checkPasswords);

    form.addEventListener('submit', (event) => {
        validateFormState();
        if (submitButton && submitButton.disabled) {
            event.preventDefault();
            alert('Por favor, corrija os erros ou preencha todos os campos obrigatórios.');
        }
    });

    validateFormState();
});
