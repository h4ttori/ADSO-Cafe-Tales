<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\FincaController;
use App\Http\Controllers\FacturacionController;
use App\Http\Controllers\InsigniaController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\OpinionController;
use App\Http\Controllers\PerfilClienteController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProductorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RolPermisoController;
use App\Http\Controllers\TipoEtiquetaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('/registro', [RegistroController::class, 'create'])->name('registro')->middleware('guest');
Route::post('/registro', [RegistroController::class, 'store'])->name('registro.store')->middleware(['guest', 'throttle:5,1']);

Route::get('/', fn () => view('inicio'));

Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/fincas', [FincaController::class, 'index'])->name('fincas.index');
    Route::get('/fincas/crear', [FincaController::class, 'create'])->name('fincas.create');
    Route::post('/fincas', [FincaController::class, 'store'])->name('fincas.store');
    Route::get('/fincas/{finca}/editar', [FincaController::class, 'edit'])->name('fincas.edit');
    Route::put('/fincas/{finca}', [FincaController::class, 'update'])->name('fincas.update');
    Route::post('/fincas/{finca}/estado', [FincaController::class, 'toggleEstado'])->name('fincas.estado');
});

Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('/productos/crear', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('/productos/{producto}/editar', [ProductoController::class, 'edit'])->name('productos.edit');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::post('/productos/{producto}/estado', [ProductoController::class, 'toggleEstado'])->name('productos.estado');
});

Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/crear', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
    Route::post('/clientes/{cliente}/estado', [ClienteController::class, 'toggleEstado'])->name('clientes.estado');
});

Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/lotes', [LoteController::class, 'index'])->name('lotes.index');
    Route::get('/lotes/entrada', [LoteController::class, 'create'])->name('lotes.create');
    Route::post('/lotes/entrada', [LoteController::class, 'store'])->name('lotes.store');
    Route::post('/lotes/{lote}/estado', [LoteController::class, 'toggleEstado'])->name('lotes.estado');
    Route::get('/lotes/por-vencer', [LoteController::class, 'porVencer'])->name('lotes.por-vencer');
});

Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::get('/inventario/movimientos', [InventarioController::class, 'movimientos'])->name('inventario.movimientos');
    Route::post('/inventario/movimiento', [InventarioController::class, 'registrarMovimiento'])->name('inventario.movimiento');
});

// FAC — Facturación
Route::middleware(['auth', 'zona:personal'])->prefix('facturacion')->name('facturacion.')->group(function () {
    Route::get('empresa', [FacturacionController::class, 'empresa'])->name('empresa');
    Route::post('empresa', [FacturacionController::class, 'guardarEmpresa'])->name('empresa.guardar');

    Route::get('resoluciones', [FacturacionController::class, 'resoluciones'])->name('resoluciones.index');
    Route::get('resoluciones/crear', [FacturacionController::class, 'crearResolucion'])->name('resoluciones.crear');
    Route::post('resoluciones', [FacturacionController::class, 'guardarResolucion'])->name('resoluciones.guardar');
    Route::post('resoluciones/{resolucion}/estado', [FacturacionController::class, 'toggleEstadoResolucion'])->name('resoluciones.estado');
});

// VTA — Ventas (zona:personal)
Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('ventas/nueva', [VentaController::class, 'nueva'])->name('ventas.nueva');
    Route::post('ventas/carrito/agregar', [VentaController::class, 'agregarAlCarrito'])->name('ventas.carrito.agregar');
    Route::post('ventas/carrito/quitar', [VentaController::class, 'quitarDelCarrito'])->name('ventas.carrito.quitar');
    Route::get('ventas/lotes/{producto}', [VentaController::class, 'lotesDeProducto'])->name('ventas.lotes');
    Route::post('ventas/facturar', [VentaController::class, 'facturar'])->name('ventas.facturar');
    Route::get('ventas', [VentaController::class, 'index'])->name('ventas.index');
    Route::get('ventas/{venta}/factura', [VentaController::class, 'factura'])->name('ventas.factura');
    Route::post('ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
});

// /mis-compras (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('mis-compras', [VentaController::class, 'misCompras'])->name('mis-compras.index');
});

// RPT — Reportes (zona:personal)
Route::middleware(['auth', 'zona:personal'])->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [ReporteController::class, 'index'])->name('index');
    Route::get('mas-vendidos', [ReporteController::class, 'masVendidos'])->name('mas-vendidos');
    Route::get('ventas-por-vendedor', [ReporteController::class, 'ventasPorVendedor'])->name('ventas-por-vendedor');
    Route::get('ingresos', [ReporteController::class, 'ingresos'])->name('ingresos');
    Route::get('ventas-vs-entradas', [ReporteController::class, 'ventasVsEntradas'])->name('ventas-vs-entradas');
});

// Catálogo público — sin login
Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('catalogo/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

// Páginas públicas de la home — sin login
Route::get('productores', [ProductorController::class, 'index'])->name('productores.index');
Route::get('contacto', [ContactoController::class, 'formulario'])->name('contacto.formulario');
Route::post('contacto', [ContactoController::class, 'enviar'])->name('contacto.enviar')->middleware('throttle:5,1');

// CON — Bandeja del formulario de contacto (zona:personal + CON_ATENDER)
Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('contactos', [ContactoController::class, 'bandeja'])->name('contactos.bandeja');
    Route::post('contactos/{contacto}/atender', [ContactoController::class, 'atender'])->name('contactos.atender');
});

// OPI — Opiniones (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('catalogo/{producto}/opinar', [OpinionController::class, 'formulario'])->name('opiniones.formulario');
    Route::post('catalogo/{producto}/opinar', [OpinionController::class, 'guardar'])->name('opiniones.guardar');
    Route::get('mis-opiniones', [OpinionController::class, 'mias'])->name('opiniones.mias');
    Route::post('opiniones/{opinion}/desactivar', [OpinionController::class, 'desactivar'])->name('opiniones.desactivar');
    Route::post('opiniones/{opinion}/reactivar', [OpinionController::class, 'reactivar'])->name('opiniones.reactivar');
    Route::get('opiniones/moderacion', [OpinionController::class, 'moderacion'])->name('opiniones.moderacion');
});

// INS — Insignias (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('insignia/solicitar', [InsigniaController::class, 'solicitar'])->name('insignia.solicitar');
    Route::post('insignia/solicitar', [InsigniaController::class, 'enviar'])->name('insignia.enviar');
    Route::get('mi-solicitud', [InsigniaController::class, 'miSolicitud'])->name('insignia.mi-solicitud');
    Route::get('insignia/revisar', [InsigniaController::class, 'revisar'])->name('insignia.revisar');
    Route::post('insignia/{solicitud}/resolver', [InsigniaController::class, 'resolver'])->name('insignia.resolver');
});

// MSG — Mensajería (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('mensajes', [MensajeController::class, 'bandeja'])->name('mensajes.bandeja');
    Route::get('mi-conversacion', [MensajeController::class, 'miConversacion'])->name('mensajes.mi-conversacion');
    Route::get('mensajes/{usuario}', [MensajeController::class, 'conversacion'])->name('mensajes.conversacion');
    Route::post('mensajes/enviar', [MensajeController::class, 'enviar'])->name('mensajes.enviar');
});

Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('/mi-perfil', [PerfilClienteController::class, 'show'])->name('perfil.show');
    Route::post('/mi-perfil', [PerfilClienteController::class, 'store'])->name('perfil.store');
    Route::put('/mi-perfil', [PerfilClienteController::class, 'update'])->name('perfil.update');
});

Route::middleware(['auth', 'zona:administrador'])->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::post('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.estado');

    Route::get('/roles/permisos', [RolPermisoController::class, 'edit'])->name('roles.permisos.edit');
    Route::post('/roles/permisos', [RolPermisoController::class, 'update'])->name('roles.permisos.update');

    Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index');
    Route::get('/categorias/crear', [CategoriaController::class, 'create'])->name('categorias.create');
    Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
    Route::get('/categorias/{categoria}/editar', [CategoriaController::class, 'edit'])->name('categorias.edit');
    Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
    Route::post('/categorias/{categoria}/estado', [CategoriaController::class, 'toggleEstado'])->name('categorias.estado');

    Route::get('/etiquetas/tipos', [TipoEtiquetaController::class, 'index'])->name('etiquetas.tipos.index');
    Route::get('/etiquetas/tipos/crear', [TipoEtiquetaController::class, 'create'])->name('etiquetas.tipos.create');
    Route::post('/etiquetas/tipos', [TipoEtiquetaController::class, 'store'])->name('etiquetas.tipos.store');
    Route::get('/etiquetas/tipos/{tipoEtiqueta}/editar', [TipoEtiquetaController::class, 'edit'])->name('etiquetas.tipos.edit');
    Route::put('/etiquetas/tipos/{tipoEtiqueta}', [TipoEtiquetaController::class, 'update'])->name('etiquetas.tipos.update');
    Route::post('/etiquetas/tipos/{tipoEtiqueta}/estado', [TipoEtiquetaController::class, 'toggleEstado'])->name('etiquetas.tipos.estado');

    Route::get('/etiquetas', [EtiquetaController::class, 'index'])->name('etiquetas.index');
    Route::get('/etiquetas/crear', [EtiquetaController::class, 'create'])->name('etiquetas.create');
    Route::post('/etiquetas', [EtiquetaController::class, 'store'])->name('etiquetas.store');
    Route::get('/etiquetas/{etiqueta}/editar', [EtiquetaController::class, 'edit'])->name('etiquetas.edit');
    Route::put('/etiquetas/{etiqueta}', [EtiquetaController::class, 'update'])->name('etiquetas.update');
    Route::post('/etiquetas/{etiqueta}/estado', [EtiquetaController::class, 'toggleEstado'])->name('etiquetas.estado');
});
