package com.cafesigev.filter;

import static com.cafesigev.filter.ReglasAcceso.Decision.IR_A_LOGIN;
import static com.cafesigev.filter.ReglasAcceso.Decision.PERMITIR;
import static com.cafesigev.filter.ReglasAcceso.Decision.PROHIBIDO;
import static com.cafesigev.filter.ReglasAcceso.evaluar;
import static org.junit.jupiter.api.Assertions.assertEquals;

import java.util.Set;
import org.junit.jupiter.api.Test;

/** Permisos de la semilla: Vendedor (8), Cliente (3); el Administrador tiene los 26 restantes. */
class ReglasAccesoTest {

    private static final Set<String> VENDEDOR = Set.of(
            "PRO_VER_COSTOS", "CLI_CREAR", "CLI_EDITAR", "INV_CONSULTAR",
            "VTA_REGISTRAR", "VTA_CONSULTAR_PROPIAS", "VTA_REIMPRIMIR", "MSG_ATENDER");

    private static final Set<String> CLIENTE = Set.of("OPI_PUBLICAR", "INS_SOLICITAR", "MSG_ESCRIBIR");

    private static final Set<String> ADMIN = Set.of(
            "USR_ADMINISTRAR", "ROL_ADMINISTRAR", "EMP_ADMINISTRAR", "RES_ADMINISTRAR",
            "CAT_ADMINISTRAR", "ETQ_ADMINISTRAR", "PRO_CREAR", "PRO_EDITAR", "PRO_DESACTIVAR",
            "PRO_VER_COSTOS", "FIN_ADMINISTRAR", "CLI_CREAR", "CLI_EDITAR", "CLI_DESACTIVAR",
            "INV_CONSULTAR", "INV_ENTRADA", "INV_AJUSTAR", "VTA_REGISTRAR", "VTA_CONSULTAR_PROPIAS",
            "VTA_CONSULTAR_TODAS", "VTA_ANULAR", "VTA_REIMPRIMIR", "RPT_VER", "OPI_MODERAR",
            "INS_APROBAR", "MSG_ATENDER");

    @Test
    void zonaPublicaNoExigeSesion() {
        for (String ruta : new String[]{"/login", "/registro", "/catalogo", "/catalogo/ficha",
                "/assets/css/estilos.css", "/"}) {
            assertEquals(PERMITIR, evaluar(ruta, null), ruta);
        }
    }

    @Test
    void ca7_rutaProtegidaSinSesionRedirigeALogin() {
        assertEquals(IR_A_LOGIN, evaluar("/productos", null));
        assertEquals(IR_A_LOGIN, evaluar("/usuarios", null));
        assertEquals(IR_A_LOGIN, evaluar("/inicio", null));
    }

    @Test
    void ca8_vendedorNoEntraAZonaDeAdministrador() {
        assertEquals(PROHIBIDO, evaluar("/usuarios", VENDEDOR));
        assertEquals(PROHIBIDO, evaluar("/usuarios/guardar", VENDEDOR));
        assertEquals(PROHIBIDO, evaluar("/roles/permisos", VENDEDOR));
        assertEquals(PROHIBIDO, evaluar("/facturacion/resoluciones", VENDEDOR));
        assertEquals(PROHIBIDO, evaluar("/inventario/movimiento", VENDEDOR));
    }

    @Test
    void vendedorEntraAZonaDePersonal() {
        for (String ruta : new String[]{"/productos", "/clientes", "/ventas", "/ventas/factura",
                "/inventario", "/lotes"}) {
            assertEquals(PERMITIR, evaluar(ruta, VENDEDOR), ruta);
        }
    }

    @Test
    void clienteNoEntraAZonaDePersonalNiDeAdministrador() {
        for (String ruta : new String[]{"/productos", "/categorias", "/etiquetas", "/clientes", "/fincas",
                "/ventas", "/inventario", "/lotes", "/reportes", "/usuarios", "/insignia/revisar",
                "/opiniones/moderacion"}) {
            assertEquals(PROHIBIDO, evaluar(ruta, CLIENTE), ruta);
        }
    }

    @Test
    void clienteEntraASuZona() {
        for (String ruta : new String[]{"/inicio", "/opiniones/nueva", "/insignia/solicitar", "/mensajes",
                "/mis-compras", "/mi-perfil"}) {
            assertEquals(PERMITIR, evaluar(ruta, CLIENTE), ruta);
        }
    }

    @Test
    void administradorEntraATodo() {
        for (String ruta : new String[]{"/usuarios", "/roles/permisos/guardar", "/etiquetas/tipos",
                "/facturacion/empresa", "/insignia/resolver", "/opiniones/moderacion",
                "/inventario/movimiento", "/productos", "/reportes"}) {
            assertEquals(PERMITIR, evaluar(ruta, ADMIN), ruta);
        }
    }

    @Test
    void laRutaMasEspecificaGanaSobreElPrefijo() {
        // /etiquetas es de personal, pero /etiquetas/tipos exige ETQ_ADMINISTRAR
        assertEquals(PERMITIR, evaluar("/etiquetas", VENDEDOR));
        assertEquals(PROHIBIDO, evaluar("/etiquetas/tipos", VENDEDOR));
    }

    @Test
    void elPrefijoSoloCoincideEnFronteraDeSegmento() {
        // "/productosX" no es "/productos": cae en la regla por defecto (exige sesión, no zona de personal)
        assertEquals(PERMITIR, evaluar("/productosX", CLIENTE));
        assertEquals(IR_A_LOGIN, evaluar("/productosX", null));
    }

    @Test
    void rutaSinReglaExigeSesion() {
        assertEquals(IR_A_LOGIN, evaluar("/algo-nuevo", null));
        assertEquals(PERMITIR, evaluar("/algo-nuevo", CLIENTE));
    }
}
