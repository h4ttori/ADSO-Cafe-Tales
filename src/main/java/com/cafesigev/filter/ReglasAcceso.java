package com.cafesigev.filter;

import com.cafesigev.util.Autorizacion;
import java.util.List;
import java.util.Set;

/**
 * Decide, para una ruta y un conjunto de permisos, si se deja pasar. Sin
 * dependencias de servlet para poder probarlo.
 *
 * <p>Esta tabla refleja {@code 01-USR-Usuarios/RT-Usuarios.md} §Observaciones
 * Técnicas, que es la única fuente de verdad: al agregar una ruta en cualquier
 * módulo se agrega en ambos sitios en la misma tarea. Una ruta que no aparezca
 * aquí exige sesión (falla cerrado), nunca queda pública.
 *
 * <p>La zona es el primer filtro, grueso. El permiso concreto lo vuelve a
 * verificar el servlet con {@code tienePermiso(...)}.
 */
public final class ReglasAcceso {

    public enum Decision { PERMITIR, IR_A_LOGIN, PROHIBIDO }

    private enum Zona {
        /** Sin sesión. */
        PUBLICA,
        /** Cualquier usuario con sesión (el servlet exige el permiso concreto). */
        SESION,
        /** Personal de la tienda: Administrador o Vendedor. */
        PERSONAL,
        /** Exige un permiso puntual (rutas de administración). */
        PERMISO
    }

    private record Regla(String ruta, Zona zona, String permiso) {
    }

    /**
     * Permisos que solo tiene el personal. Un Cliente no tiene ninguno; se usa
     * para distinguir la zona de personal sin comparar el nombre del rol.
     */
    static final Set<String> PERMISOS_DE_PERSONAL = Set.of(
            "INV_CONSULTAR", "VTA_REGISTRAR", "VTA_CONSULTAR_PROPIAS", "VTA_CONSULTAR_TODAS",
            "CLI_CREAR", "PRO_VER_COSTOS", "MSG_ATENDER", "USR_ADMINISTRAR");

    private static final List<Regla> REGLAS = List.of(
            // Pública
            new Regla("/login", Zona.PUBLICA, null),
            new Regla("/logout", Zona.PUBLICA, null),
            new Regla("/registro", Zona.PUBLICA, null),
            new Regla("/catalogo", Zona.PUBLICA, null),      // incluye /catalogo/ficha
            new Regla("/assets", Zona.PUBLICA, null),
            new Regla("/index.jsp", Zona.PUBLICA, null),     // solo redirige a /inicio

            // Con sesión (Cliente autenticado; el servlet exige el permiso concreto)
            new Regla("/inicio", Zona.SESION, null),
            new Regla("/opiniones/nueva", Zona.SESION, null),
            new Regla("/opiniones/editar", Zona.SESION, null),
            new Regla("/opiniones/mias", Zona.SESION, null),
            new Regla("/insignia/solicitar", Zona.SESION, null),
            new Regla("/insignia/mi-solicitud", Zona.SESION, null),
            new Regla("/mensajes", Zona.SESION, null),       // cliente y bandeja de la tienda
            new Regla("/mis-compras", Zona.SESION, null),
            new Regla("/mi-perfil", Zona.SESION, null),

            // Solo personal
            new Regla("/productos", Zona.PERSONAL, null),
            new Regla("/categorias", Zona.PERSONAL, null),
            new Regla("/etiquetas", Zona.PERSONAL, null),
            new Regla("/clientes", Zona.PERSONAL, null),
            new Regla("/fincas", Zona.PERSONAL, null),
            new Regla("/ventas", Zona.PERSONAL, null),       // incluye /ventas/factura
            new Regla("/inventario", Zona.PERSONAL, null),
            new Regla("/lotes", Zona.PERSONAL, null),
            new Regla("/reportes", Zona.PERSONAL, null),

            // Administración: se exige el permiso, no el rol
            new Regla("/usuarios", Zona.PERMISO, "USR_ADMINISTRAR"),
            new Regla("/roles/permisos", Zona.PERMISO, "ROL_ADMINISTRAR"),
            new Regla("/etiquetas/tipos", Zona.PERMISO, "ETQ_ADMINISTRAR"),
            new Regla("/facturacion/empresa", Zona.PERMISO, "EMP_ADMINISTRAR"),
            new Regla("/facturacion/resoluciones", Zona.PERMISO, "RES_ADMINISTRAR"),
            new Regla("/insignia/revisar", Zona.PERMISO, "INS_APROBAR"),
            new Regla("/insignia/resolver", Zona.PERMISO, "INS_APROBAR"),
            new Regla("/opiniones/moderacion", Zona.PERMISO, "OPI_MODERAR"),
            new Regla("/inventario/movimiento", Zona.PERMISO, "INV_AJUSTAR"),
            new Regla("/inventario/ajuste", Zona.PERMISO, "INV_AJUSTAR"));

    private ReglasAcceso() {
    }

    /**
     * @param ruta     ruta dentro de la aplicación (servletPath + pathInfo), p. ej. {@code /productos}
     * @param permisos códigos de la sesión, o {@code null} si no hay sesión iniciada
     */
    public static Decision evaluar(String ruta, Set<String> permisos) {
        if ("/".equals(ruta)) {
            return Decision.PERMITIR;               // la raíz solo redirige a /inicio
        }
        Regla regla = buscar(ruta);
        Zona zona = regla == null ? Zona.SESION : regla.zona();

        if (zona == Zona.PUBLICA) {
            return Decision.PERMITIR;
        }
        if (permisos == null) {
            return Decision.IR_A_LOGIN;
        }
        return switch (zona) {
            case PERSONAL -> Autorizacion.tieneAlguno(permisos, PERMISOS_DE_PERSONAL)
                    ? Decision.PERMITIR : Decision.PROHIBIDO;
            case PERMISO -> permisos.contains(regla.permiso())
                    ? Decision.PERMITIR : Decision.PROHIBIDO;
            default -> Decision.PERMITIR;
        };
    }

    /** La regla más específica: coincide la ruta exacta o un prefijo en frontera de segmento. */
    private static Regla buscar(String ruta) {
        Regla mejor = null;
        for (Regla r : REGLAS) {
            boolean coincide = ruta.equals(r.ruta()) || ruta.startsWith(r.ruta() + "/");
            if (coincide && (mejor == null || r.ruta().length() > mejor.ruta().length())) {
                mejor = r;
            }
        }
        return mejor;
    }
}
