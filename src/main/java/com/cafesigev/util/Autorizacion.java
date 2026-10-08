package com.cafesigev.util;

import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import java.util.Set;

/**
 * Única forma de preguntar "¿puede hacer esto?". Lee el Set de códigos de
 * permiso que quedó en la sesión al iniciar sesión. Nunca compara el nombre
 * del rol. Es diminuta a propósito: si la autorización se repartiera entre los
 * servlets, cada uno la implementaría un poco distinto.
 */
public final class Autorizacion {

    /** Atributos de sesión que fija el login. */
    public static final String ATTR_USUARIO = "usuario";
    public static final String ATTR_USUARIO_ID = "usuarioId";
    public static final String ATTR_ROL = "rol";
    public static final String ATTR_PERMISOS = "permisos";

    private Autorizacion() {
    }

    public static boolean tienePermiso(HttpSession sesion, String codigo) {
        return sesion != null && contiene(permisosDe(sesion), codigo);
    }

    public static boolean tienePermiso(HttpServletRequest request, String codigo) {
        return tienePermiso(request.getSession(false), codigo);
    }

    /** Verdadero si la sesión tiene al menos uno de los códigos. */
    public static boolean tieneAlguno(Set<String> permisos, Set<String> codigos) {
        if (permisos == null) {
            return false;
        }
        for (String c : codigos) {
            if (permisos.contains(c)) {
                return true;
            }
        }
        return false;
    }

    @SuppressWarnings("unchecked")
    public static Set<String> permisosDe(HttpSession sesion) {
        if (sesion == null) {
            return null;
        }
        Object valor = sesion.getAttribute(ATTR_PERMISOS);
        return valor instanceof Set ? (Set<String>) valor : null;
    }

    private static boolean contiene(Set<String> permisos, String codigo) {
        return permisos != null && permisos.contains(codigo);
    }
}
