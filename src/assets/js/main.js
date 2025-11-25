cat > src/public/assets/js/main.js << 'EOF'
(function() {
'use strict';

// -----------------------------------------------------------------------------
// Mini CRUD AJAX — Lado cliente
// -----------------------------------------------------------------------------

const URL_API_SERVIDOR = '/api.php';

const nodoCuerpoTablaUsuarios = document.getElementById('tbody');
const formularioAltaUsuario = document.getElementById('formCreate');
const nodoZonaMensajesEstado = document.getElementById('msg');

// -----------------------------------------------------------------------------
// Mostrar mensajes temporales
// -----------------------------------------------------------------------------
function mostrarMensajeDeEstado(tipoEstado, textoMensaje) {
    nodoZonaMensajesEstado.className = tipoEstado;
    nodoZonaMensajesEstado.textContent = textoMensaje;
    
    if (tipoEstado !== '') {
        setTimeout(() => {
            nodoZonaMensajesEstado.className = '';
            nodoZonaMensajesEstado.textContent = '';
        }, 2000);
    }
}

// -----------------------------------------------------------------------------
// Pintar usuarios en la tabla
// -----------------------------------------------------------------------------
function renderizarTablaDeUsuarios(arrayUsuarios) {
    nodoCuerpoTablaUsuarios.innerHTML = '';
    
    arrayUsuarios.forEach((usuario, index) => {
        const fila = document.createElement('tr');
        
        fila.innerHTML = `
            <td>${index + 1}</td>
            <td>${usuario.nombre}</td>
            <td>${usuario.email}</td>
            <td>
                <button data-id="${usuario.id}">Eliminar</button>
            </td>
        `;
        
        nodoCuerpoTablaUsuarios.appendChild(fila);
    });
}

// -----------------------------------------------------------------------------
// Obtener listado desde la API
// -----------------------------------------------------------------------------
async function obtenerYMostrarListadoDeUsuarios() {
    try {
        const respuesta = await fetch(`${URL_API_SERVIDOR}?action=list`);
        const datos = await respuesta.json();
        
        if (!datos.ok) {
            throw new Error(datos.error || 'Error al obtener listado');
        }
        
        renderizarTablaDeUsuarios(datos.data);
    } catch (error) {
        mostrarMensajeDeEstado('error', error.message);
    }
}

// -----------------------------------------------------------------------------
// Enviar formulario (crear usuario)
// -----------------------------------------------------------------------------
formularioAltaUsuario.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    
    const formData = new FormData(formularioAltaUsuario);
    const datosUsuario = {
        nombre: formData.get('nombre'),
        email: formData.get('email'),
        password: formData.get('password')
    };
    
    try {
        const respuesta = await fetch(`${URL_API_SERVIDOR}?action=create`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(datosUsuario)
        });
        
        const datos = await respuesta.json();
        
        if (!datos.ok) {
            throw new Error(datos.error || 'Error al crear usuario');
        }
        
        renderizarTablaDeUsuarios(datos.data);
        formularioAltaUsuario.reset();
        mostrarMensajeDeEstado('ok', 'Usuario agregado correctamente');
    } catch (error) {
        mostrarMensajeDeEstado('error', error.message);
    }
});

// -----------------------------------------------------------------------------
// Eliminar usuario (delegación de eventos)
// -----------------------------------------------------------------------------
nodoCuerpoTablaUsuarios.addEventListener('click', async (evento) => {
    const boton = evento.target.closest('button[data-id]');
    if (!boton) return;
    
    const idAEliminar = parseInt(boton.dataset.id, 10);
    
    if (!confirm('¿Eliminar este usuario?')) return;
    
    try {
        const respuesta = await fetch(`${URL_API_SERVIDOR}?action=delete`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ id: idAEliminar })
        });
        
        const datos = await respuesta.json();
        
        if (!datos.ok) {
            throw new Error(datos.error || 'Error al eliminar');
        }
        
        renderizarTablaDeUsuarios(datos.data);
        mostrarMensajeDeEstado('ok', 'Usuario eliminado');
    } catch (error) {
        mostrarMensajeDeEstado('error', error.message);
    }
});

// -----------------------------------------------------------------------------
// Inicializar
// -----------------------------------------------------------------------------
obtenerYMostrarListadoDeUsuarios();

})();
EOF