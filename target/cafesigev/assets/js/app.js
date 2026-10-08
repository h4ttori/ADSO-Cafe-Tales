// Los <select data-autoenviar> envían su formulario al cambiar (sin JavaScript en línea).
document.addEventListener('change', function (evento) {
    if (evento.target.matches('select[data-autoenviar]')) {
        evento.target.form.submit();
    }
});

// Validación en el navegador. Es una ayuda de usabilidad: el servidor SIEMPRE vuelve a validar.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-validar]').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            var valido = true;
            // campos que no pueden ser menores que otro (rangos, vigencias)
            form.querySelectorAll('[data-no-menor-que]').forEach(function (campo) {
                var otro = form.querySelector('#' + campo.dataset.noMenorQue);
                var invertido = false;
                if (otro && campo.value !== '' && otro.value !== '') {
                    // las fechas ISO (aaaa-mm-dd) se comparan bien como texto; los números no
                    invertido = campo.type === 'number'
                        ? Number(campo.value) < Number(otro.value)
                        : campo.value < otro.value;
                }
                campo.setCustomValidity(invertido ? campo.dataset.mensaje : '');
            });
            form.querySelectorAll('input[required], select[required], textarea[required]').forEach(function (campo) {
                var ok = campo.checkValidity();
                campo.classList.toggle('invalido', !ok);
                if (!ok && valido) {
                    campo.focus();
                }
                valido = valido && ok;
            });
            if (!valido) {
                evento.preventDefault();
            }
        });
    });
});
