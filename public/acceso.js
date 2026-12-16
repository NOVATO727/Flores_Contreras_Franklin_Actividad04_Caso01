const formulario = document.getElementById('formulario-acceso');
const claveDemo = document.getElementById('clave-demo');
const entrar = formulario.querySelector('button[value="entrar"]');

for (const cuenta of document.querySelectorAll('[data-usuario-demo]')) {
    cuenta.addEventListener('click', () => {
        formulario.elements.usuario.value = cuenta.dataset.usuarioDemo;
        formulario.elements.clave.value = claveDemo.textContent.trim();
        entrar.focus();
    });
}
