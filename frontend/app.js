// URL base de la API (termina en /index.php)
const API = 'http://localhost:8000/index.php';

const lista = document.getElementById('lista');
const formulario = document.getElementById('formulario');
const mensaje = document.getElementById('mensaje');
const selectCategoria = document.getElementById('categoria');

// ---------- Mensajes de éxito o error ----------
function mostrarMensaje(texto, tipo) {
  mensaje.textContent = texto;          // textContent: salida segura en el DOM
  mensaje.className = tipo;
  mensaje.hidden = false;
}

// ---------- Función general para llamar a la API con fetch ----------
async function llamarApi(metodo, ruta, datos) {
  const opciones = { method: metodo };
  if (datos) {
    opciones.headers = { 'Content-Type': 'application/json' };
    opciones.body = JSON.stringify(datos);
  }

  let respuesta;
  try {
    respuesta = await fetch(API + ruta, opciones);
  } catch (e) {
    throw { mensaje: 'No se pudo conectar con la API. ¿Está encendido el backend?' };
  }

  if (respuesta.status === 204) return null;      // DELETE: no trae cuerpo
  const json = await respuesta.json();
  if (!respuesta.ok) {
    throw { mensaje: json.error, errores: json.errores || {} };
  }
  return json;
}

// ---------- Categorías (se cargan desde la API) ----------
async function cargarCategorias() {
  const categorias = await llamarApi('GET', '/categorias');
  selectCategoria.replaceChildren(new Option('-- Seleccione --', ''));
  for (const c of categorias) {
    selectCategoria.add(new Option(c.nombre, c.id));
  }
}

// ---------- Listado ----------
function crearCelda(texto, clase) {
  const td = document.createElement('td');
  td.textContent = texto;
  if (clase) td.className = clase;
  return td;
}

function crearBoton(texto, clase, accion) {
  const b = document.createElement('button');
  b.type = 'button';
  b.textContent = texto;
  b.className = clase;
  b.addEventListener('click', accion);
  return b;
}

async function cargarProductos() {
  const productos = await llamarApi('GET', '/productos');
  lista.replaceChildren();

  if (productos.length === 0) {
    const tr = document.createElement('tr');
    const td = crearCelda('No hay productos registrados.');
    td.colSpan = 5;
    tr.append(td);
    lista.append(tr);
    return;
  }

  for (const p of productos) {
    const tr = document.createElement('tr');
    tr.append(
      crearCelda(p.nombre),
      crearCelda('₡' + p.precio.toLocaleString('es-CR', { minimumFractionDigits: 2 }), 'num'),
      crearCelda(p.existencias, 'num'),
      crearCelda(p.categoria)
    );
    const acciones = document.createElement('td');
    acciones.append(
      crearBoton('Editar', 'secundario', () => editarProducto(p.id)),
      ' ',
      crearBoton('Eliminar', 'eliminar', () => eliminarProducto(p))
    );
    tr.append(acciones);
    lista.append(tr);
  }
}

// ---------- Formulario: crear y editar ----------
function limpiarFormulario() {
  formulario.reset();
  document.getElementById('id').value = '';
  document.getElementById('titulo-formulario').textContent = 'Nuevo producto';
  document.getElementById('btn-cancelar').hidden = true;
  quitarErrores();
}

function quitarErrores() {
  formulario.querySelectorAll('.error-campo').forEach(e => e.remove());
}

function mostrarErroresCampos(errores) {
  quitarErrores();
  for (const campo in errores) {
    const id = campo === 'categoria_id' ? 'categoria' : campo;
    const small = document.createElement('small');
    small.className = 'error-campo';
    small.textContent = errores[campo];
    document.getElementById(id).parentElement.append(small);
  }
}

async function editarProducto(id) {
  try {
    const p = await llamarApi('GET', '/productos/' + id);
    document.getElementById('id').value = p.id;
    document.getElementById('nombre').value = p.nombre;
    document.getElementById('precio').value = p.precio;
    document.getElementById('existencias').value = p.existencias;
    selectCategoria.value = p.categoria_id;
    document.getElementById('titulo-formulario').textContent = 'Editar producto';
    document.getElementById('btn-cancelar').hidden = false;
    quitarErrores();
    document.getElementById('nombre').focus();
  } catch (e) {
    mostrarMensaje(e.mensaje, 'error');
  }
}

formulario.addEventListener('submit', async (evento) => {
  evento.preventDefault();          // no se recarga la página

  const id = document.getElementById('id').value;
  const datos = {
    nombre: document.getElementById('nombre').value,
    precio: document.getElementById('precio').value === '' ? null : Number(document.getElementById('precio').value),
    existencias: document.getElementById('existencias').value === '' ? null : Number(document.getElementById('existencias').value),
    categoria_id: selectCategoria.value === '' ? null : Number(selectCategoria.value),
  };

  try {
    if (id) {
      await llamarApi('PUT', '/productos/' + id, datos);
    } else {
      await llamarApi('POST', '/productos', datos);
    }
    limpiarFormulario();
    await cargarProductos();
    mostrarMensaje(id ? 'Producto actualizado correctamente.' : 'Producto creado correctamente.', 'ok');
  } catch (e) {
    mostrarErroresCampos(e.errores || {});
    mostrarMensaje(e.mensaje, 'error');
  }
});

document.getElementById('btn-cancelar').addEventListener('click', limpiarFormulario);

// ---------- Eliminar (con confirmación) ----------
async function eliminarProducto(p) {
  if (!confirm('¿Seguro que desea eliminar "' + p.nombre + '"?')) return;
  try {
    await llamarApi('DELETE', '/productos/' + p.id);
    if (document.getElementById('id').value == p.id) limpiarFormulario();
    await cargarProductos();
    mostrarMensaje('Producto eliminado correctamente.', 'ok');
  } catch (e) {
    mostrarMensaje(e.mensaje, 'error');
  }
}

// ---------- Inicio ----------
(async function () {
  try {
    await cargarCategorias();
    await cargarProductos();
  } catch (e) {
    mostrarMensaje(e.mensaje, 'error');
  }
})();
