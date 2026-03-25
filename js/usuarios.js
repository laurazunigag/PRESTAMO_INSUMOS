document.addEventListener('DOMContentLoaded', () => {
  const btnMostrar = document.getElementById('btnMostrar');
  const btnBuscar = document.getElementById('btnBuscar');
  const listaInsumos = document.getElementById('listaInsumos');
  const buscarInput = document.getElementById('buscarInsumo');
  const cerrarSesionBtn = document.getElementById('cerrarSesion');

  cargarNotificaciones();
  setInterval(cargarNotificaciones, 30000);

  fetch('../php/obtener_usuario.php')
    .then(res => res.json())
    .then(data => {
      if (data.nombre && data.perfil) {
        document.getElementById('nombreUsuario').textContent = data.nombre;
        document.getElementById('perfilUsuario').textContent = data.perfil;
      }
    })
    .catch(err => console.error('Error al cargar usuario:', err));

  // SOLICITUDES DE USUARIO
  function cargarSolicitudes() {
    fetch('../php/obtener_solicitudes.php')
      .then(res => res.json())
      .then(data => {
        const tbody = document.getElementById('solicitudesBody');
        tbody.innerHTML = '';
        
        if (data.error) {
          tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.error}</td></tr>`;
          console.error('Error detallado:', data);
          return;
        }
        
        if (data.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay solicitudes disponibles.</td></tr>';
        } else {
          data.forEach(solicitud => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td>${solicitud.id_reserva}</td>
              <td>${solicitud.nombre_insumo}</td>
              <td>${solicitud.estado}</td>
              <td>${solicitud.fecha_inicio}</td>
              <td>${solicitud.fecha_fin}</td>
              <td>${solicitud.fecha_solicitud}</td>
            `;
            tbody.appendChild(tr);
          });
        }
      })
      .catch(err => {
        console.error('Error:', err);
        document.getElementById('solicitudesBody').innerHTML = 
          '<tr><td colspan="6" class="text-center text-danger">Error al cargar las solicitudes</td></tr>';
      });
  }

  document.getElementById('btnCargarSolicitudes').addEventListener('click', cargarSolicitudes);

  if (cerrarSesionBtn) {
    cerrarSesionBtn.addEventListener('click', () => {
      window.location.href = '../php/cerrar_sesion.php';
    });
  }

  // Insumos disponibles
  function cargarTablaInsumos() {
    const formData = new FormData();
    formData.append('accion', 'mostrar');
    fetch('../php/insumos.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.text())
    .then(html => {
      document.getElementById('listaInsumos').innerHTML = html;
      agregarBotonesReservar();
    });
  }

  function agregarBotonesReservar() {
    const filas = document.querySelectorAll('#listaInsumos table tr');
    if (filas.length > 1) {
      filas[0].innerHTML += '<th>Acción</th>';
      for (let i = 1; i < filas.length; i++) {
        const id = filas[i].children[0].textContent;
        filas[i].innerHTML += `<td><button onclick="reservarInsumo(${id})">Reservar</button></td>`;
      }
    }
  }

  window.cargarTablaInsumos = cargarTablaInsumos;
  cargarTablaInsumos();

  const modal = document.getElementById('modalReserva');
  const closeModal = document.querySelector('.modal .close');
  let insumoSeleccionado = null;

  window.reservarInsumo = function(id) {
    document.getElementById('idInsumoReserva').value = id;
    modal.style.display = 'block';
  };

  closeModal.onclick = function() {
    modal.style.display = 'none';
  };
  window.onclick = function(event) {
    if (event.target == modal) {
      modal.style.display = 'none';
    }
  };

  function mostrarMensaje(elemento, mensaje, tipo) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${tipo}`;
    alertDiv.textContent = mensaje;
    elemento.innerHTML = '';
    elemento.appendChild(alertDiv);
    
    setTimeout(() => {
      alertDiv.remove();
    }, 5000);
  }

  document.getElementById('formCrearUsuario').addEventListener('submit', (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    fetch('../php/usuarios.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.text())
    .then(data => {
      const mensajeDiv = document.getElementById('mensajeCrear');
      if (data.includes('exitosamente')) {
        mostrarMensaje(mensajeDiv, 'Usuario creado exitosamente', 'success');
        e.target.reset();
      } else {
        mostrarMensaje(mensajeDiv, 'Error al crear usuario', 'danger');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      mostrarMensaje(document.getElementById('mensajeCrear'), 'Error al procesar la solicitud', 'danger');
    });
  });

  function cargarNotificaciones() {
    fetch('../php/notificaciones.php?accion=obtener')
      .then(response => response.json())
      .then(data => {
        const listaNotificaciones = document.getElementById('listaNotificaciones');
        const contador = document.getElementById('contadorNotificaciones');
        
        if (!listaNotificaciones || !contador) return;
        
        listaNotificaciones.innerHTML = '';
        const notificacionesNoLeidas = data.filter(notif => notif.leida === '0' || notif.leida === 0).length;
        contador.textContent = notificacionesNoLeidas;
        
        if (notificacionesNoLeidas === 0) {
          contador.style.display = 'none';
        } else {
          contador.style.display = 'block';
        }
        
        data.forEach(notif => {
          const div = document.createElement('div');
          div.className = `notificacion ${(notif.leida === '1' || notif.leida === 1) ? 'leida' : ''}`;
          div.innerHTML = `
            <div class="notificacion-contenido">
              <p>${notif.mensaje}</p>
              <small>${notif.fecha}</small>
            </div>
            ${(notif.leida === '0' || notif.leida === 0) ? '<button class="btn btn-sm btn-outline-primary" onclick="marcarLeida(' + notif.id + ')">Marcar como leída</button>' : ''}
          `;
          listaNotificaciones.appendChild(div);
        });
      })
      .catch(error => console.error('Error al cargar notificaciones:', error));
  }

  window.marcarLeida = function(id) {
    fetch('../php/notificaciones.php?accion=marcar', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `id=${id}`
    })
    .then(() => {
      cargarNotificaciones();
    })
    .catch(error => console.error('Error al marcar notificación:', error));
  };

  window.marcarTodasLeidas = function() {
    fetch('../php/notificaciones.php?accion=marcar_todas', {
      method: 'POST'
    })
    .then(() => {
      cargarNotificaciones();
    })
    .catch(error => console.error('Error al marcar todas las notificaciones:', error));
  };
}); 